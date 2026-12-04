"""Check generated documentation routes, metadata and local links after a hub build."""
import json
import os
import sys
from html.parser import HTMLParser
from pathlib import Path
from urllib.parse import quote, unquote, urljoin, urlsplit
from xml.etree import ElementTree as ET

ROOT = Path(__file__).resolve().parents[2]
DOCS = ROOT / "docs"
SITE = os.environ.get("DOCS_SITE_URL") or "https://mrpunyapal.github.io/laravel-auditor"
BASE = "/" + (os.environ.get("DOCS_BASE_URL") or "/laravel-auditor/").strip("/")
BASE = BASE.rstrip("/")
BRANCH = os.environ.get("DOCS_EDIT_BRANCH") or "main"
HUBS = ("overview", "php", "rust", "go")
LEGACY_HOME_ANCHORS = (
    "choose-your-framework", "why-it-exists", "how-it-works",
    "what-the-package-provides", "what-the-ai-agent-provides",
    "what-it-does-not-do", "who-is-it-for", "quick-start", "next",
)
LEGACY = {
    "agents": "php/agents", "change-review": "php/change-review",
    "contributing": "overview/contributing", "dsa": "php/dsa",
    "findings": "php/findings", "future": "overview/future",
    "github-annotations": "php/github-annotations", "installation": "php/installation",
    "mcp": "php/mcp", "migration-risk": "php/migration-risk",
    "multi-language": "overview/architecture", "prompts": "php/prompts",
    "releasing": "overview/releasing", "roadmap": "overview/roadmap",
    "rules": "php/rules", "security-monitoring": "php/security-monitoring",
    "snapshots": "php/snapshots", "usage": "php/usage",
}
ERRORS = []


def check(ok, message):
    if not ok:
        ERRORS.append(message)


class Page(HTMLParser):
    def __init__(self, path):
        super().__init__(convert_charrefs=True)
        self.links = []
        self.ids = set()
        self.options = []
        self.canonicals = []
        self.meta = {}
        self.feed(path.read_text(encoding="utf-8"))

    def handle_starttag(self, tag, attributes):
        a = dict(attributes)
        if a.get("id"):
            self.ids.add(a["id"])
        if tag == "a" and a.get("href"):
            self.links.append(a["href"])
        if tag == "option" and a.get("value"):
            self.options.append(a["value"])
        if tag == "link" and a.get("rel") == "canonical":
            self.canonicals.append(a.get("href"))
        if tag == "meta" and ("property" in a or "name" in a):
            self.meta[a.get("property", a.get("name"))] = a.get("content")


def output_file(route):
    return DOCS / route.strip("/") / "index.html"


def sitemap(path):
    root = ET.parse(path).getroot()
    return [loc.text for loc in root.findall(".//{*}loc")]


def route_for_source(hub, path):
    return hub + "/" + ("" if path.stem == "index" else path.stem + "/")


def main():
    pages = {}
    for hub in HUBS:
        for source in sorted((ROOT / "md" / hub).glob("*.md")):
            route = route_for_source(hub, source)
            file = output_file(route)
            check(file.is_file(), f"Missing page: {route}")
            if not file.is_file():
                continue
            page = Page(file)
            pages[route] = page
            url = SITE.rstrip("/") + "/" + route
            check(page.canonicals == [url], f"Canonical: {route}")
            check(page.meta.get("og:url") == url, f"OG URL: {route}")
            for key in ("og:image", "twitter:image"):
                image = page.meta.get(key)
                cover = SITE.rstrip("/") + "/" + hub + "/og/cover.png"
                if os.environ.get("DOCS_CAPTURE_OG") == "1":
                    check(image == cover, f"Missing or incorrect captured cover: {route} {key}")
                if image:
                    check(image == cover and (DOCS / hub / "og/cover.png").is_file(),
                          f"Missing or incorrect image: {route} {image}")
            expected_options = {BASE + "/" + item + "/" for item in HUBS}
            check(expected_options.issubset(set(page.options)), f"Switcher: {route}")
            edit = f"https://github.com/mrpunyapal/laravel-auditor/edit/{quote(BRANCH, safe='')}/md/{hub}/{source.name}"
            check(edit in page.links, f"Edit link: {route}")
            text = file.read_text(encoding="utf-8").lower()
            for stale in ("implemented on main, unreleased", "php remains the only released package",
                          "php is the only released package"):
                check(stale not in text, f"Stale release wording: {route}: {stale}")
        expected = {SITE.rstrip("/") + "/" + route for route in pages if route.startswith(hub + "/")}
        urls = sitemap(DOCS / hub / "sitemap.xml")
        check(len(urls) == len(set(urls)) and set(urls) == expected, f"Sitemap: {hub}")
        search = json.loads((DOCS / hub / "search-index.json").read_text())
        expected_search = {"/" + route.removeprefix(hub + "/").rstrip("/") for route in pages
                           if route.startswith(hub + "/")}
        check({entry["url"].rstrip("/") or "/" for entry in search} == expected_search,
              f"Entry search: {hub}")
        llms = (DOCS / hub / "llms.txt").read_text()
        for url in expected:
            check("- " + url + ":" in llms, f"AI index missing {url}")
        for name in ("llms-full.txt", "export/docs.md"):
            check((DOCS / hub / name).stat().st_size > 0, f"Empty export: {hub}/{name}")

    expected = {SITE.rstrip("/") + "/" + route for route in pages}
    overview = pages.get("overview/")
    check(overview is not None and set(LEGACY_HOME_ANCHORS).issubset(set(overview.ids)),
          "Legacy homepage anchors")
    urls = sitemap(DOCS / "sitemap.xml")
    check(len(urls) == len(set(urls)) and set(urls) == expected, "Root sitemap")
    for url in expected:
        check("- " + url + ":" in (DOCS / "llms.txt").read_text(), f"Root AI index: {url}")
    for old, target in {"": "overview", **LEGACY}.items():
        file = output_file(old)
        check(file.is_file(), f"Missing redirect: {old}")
        if not file.is_file():
            continue
        redirect = Page(file)
        check(redirect.canonicals == [SITE.rstrip("/") + "/" + target + "/"], f"Redirect canonical: {old}")
        check(redirect.meta.get("robots") == "noindex, follow", f"Redirect indexing: {old}")
        html = file.read_text()
        check("location.search + location.hash" in html, f"Redirect suffix: {old}")
        check('http-equiv="refresh"' in html and "<a href=" in html,
              f"No-JavaScript fallback: {old}")
        check(output_file(target).is_file(), f"Redirect target: {old}")

    expected_html = {output_file(route) for route in pages}
    expected_html.update(output_file(old) for old in ("", *LEGACY))
    # Docsmith generates one Open Graph preview page for the root and each hub.
    allowed_previews = {DOCS / "og" / "preview" / "cover" / "index.html"}
    allowed_previews.update(DOCS / hub / "og" / "preview" / "cover" / "index.html" for hub in HUBS)
    stale_html = set(DOCS.rglob("index.html")) - expected_html - allowed_previews
    check(not stale_html, "Stale generated HTML: " + ", ".join(
        str(path.relative_to(DOCS)).replace(os.sep, "/")
        for path in sorted(stale_html, key=str)
    ))

    # Local navigational links, including same-page anchors, on canonical pages.
    # Absolute links outside this site are deliberately not network-probed.
    host = urlsplit(SITE).netloc
    for route, page in pages.items():
        current = SITE.rstrip("/") + "/" + route
        for href in page.links:
            url = urlsplit(urljoin(current, href))
            if url.scheme not in ("http", "https") or url.netloc != host:
                continue
            if BASE and not (url.path == BASE or url.path.startswith(BASE + "/")):
                if not urlsplit(href).netloc:
                    check(False, f"Local link escapes project base: {route} -> {href}")
                continue
            relative = unquote(url.path.removeprefix(BASE)).lstrip("/")
            candidate = DOCS / relative
            if candidate.is_dir():
                candidate = candidate / "index.html"
            check(candidate.is_file(), f"Broken link: {route} -> {href}")
            if candidate.is_file() and candidate.suffix == ".html" and url.fragment:
                target = Page(candidate)
                if relative.rstrip("/") in LEGACY:
                    continue  # Fragment carried to the canonical destination by redirect.
                check(unquote(url.fragment) in target.ids, f"Broken anchor: {route} -> {href}")

    if ERRORS:
        print("\n".join(ERRORS), file=sys.stderr)
        return 1
    print(f"Validated {len(pages)} pages, {len(LEGACY) + 1} redirects, sitemaps, AI indexes, search and local links.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
