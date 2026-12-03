use std::collections::BTreeMap;
use std::fmt;
use std::sync::OnceLock;

use serde::Serialize;
use serde_json::{Value, json};

use crate::strict_json;

const SCHEMA: &str = include_str!("../resources/observation-v1.schema.json");

/// Sanitized error categories, without input values or raw validator errors.
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum Error {
    Json,
    Schema,
    Contract,
    AmbiguousIdentity,
    IncompleteEvidence,
    ForeignKeyArity,
    RouteOrderMismatch,
}

impl fmt::Display for Error {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        f.write_str(match self {
            Self::Json => "invalid portable JSON",
            Self::Schema => "invalid observation schema",
            Self::Contract => "embedded contract initialization failed",
            Self::AmbiguousIdentity => "duplicate normalized identity",
            Self::IncompleteEvidence => "observed section contains unknown metadata",
            Self::ForeignKeyArity => "foreign key column arity mismatch",
            Self::RouteOrderMismatch => "route order does not enumerate observed routes",
        })
    }
}

impl std::error::Error for Error {}

#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum Section {
    Routes,
    RouteOrder,
    Schema,
    Dependencies,
    Authorization,
    Migrations,
}

impl Section {
    pub const ALL: [Self; 6] = [
        Self::Routes,
        Self::RouteOrder,
        Self::Schema,
        Self::Dependencies,
        Self::Authorization,
        Self::Migrations,
    ];

    pub const fn as_str(self) -> &'static str {
        match self {
            Self::Routes => "routes",
            Self::RouteOrder => "route_order",
            Self::Schema => "schema",
            Self::Dependencies => "dependencies",
            Self::Authorization => "authorization",
            Self::Migrations => "migrations",
        }
    }
}

#[derive(Debug, Clone, PartialEq, Eq, Serialize)]
#[serde(tag = "status", rename_all = "snake_case")]
pub enum Comparison {
    NotRequested,
    Incomplete,
    Incomparable,
    Compared {
        added: Vec<Value>,
        removed: Vec<Value>,
        modified: Vec<Value>,
        order_changed: bool,
    },
}

/// Validated and normalized portable evidence. No mutable document access.
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Observation(Value);

impl Observation {
    pub fn from_json(input: &str) -> Result<Self, Error> {
        let mut document = strict_json::parse(input)?;
        if !validator()?.is_valid(&document) {
            return Err(Error::Schema);
        }
        validate_semantics(&document)?;
        for section in Section::ALL {
            let payload = &mut document["sections"][section.as_str()];
            let index = index_records(section, payload)?;
            let records = if section == Section::RouteOrder {
                index
                    .sequence
                    .iter()
                    .map(|key| index.records[key].value.clone())
                    .collect()
            } else {
                index
                    .records
                    .into_values()
                    .map(|entry| entry.value)
                    .collect()
            };
            payload["records"] = Value::Array(records);
        }
        document.sort_all_objects();
        Ok(Self(document))
    }

    pub fn as_value(&self) -> &Value {
        &self.0
    }

    /// Compact deterministic JSON, normalized sets and unordered records.
    pub fn to_json(&self) -> Result<String, Error> {
        serde_json::to_string(&self.0).map_err(|_| Error::Json)
    }

    /// Compare one section. Callers must establish matching app/environment.
    pub fn compare(&self, after: &Self, section: Section) -> Result<Comparison, Error> {
        let a = &self.0["sections"][section.as_str()];
        let b = &after.0["sections"][section.as_str()];
        if a["status"] == "not_requested" && b["status"] == "not_requested" {
            return Ok(Comparison::NotRequested);
        }
        if a["status"] != "observed" || b["status"] != "observed" {
            return Ok(Comparison::Incomplete);
        }
        if a["scope"] != b["scope"]
            || self.0["producer"]["language"] != after.0["producer"]["language"]
            || self.0["producer"]["framework"] != after.0["producer"]["framework"]
        {
            return Ok(Comparison::Incomparable);
        }
        let old = index_records(section, a)?;
        let new = index_records(section, b)?;
        let added = new
            .records
            .iter()
            .filter(|(key, _)| !old.records.contains_key(*key))
            .map(|(_, entry)| entry.identity.clone())
            .collect();
        let removed = old
            .records
            .iter()
            .filter(|(key, _)| !new.records.contains_key(*key))
            .map(|(_, entry)| entry.identity.clone())
            .collect();
        let modified = old
            .records
            .iter()
            .filter_map(|(key, entry)| {
                new.records
                    .get(key)
                    .filter(|next| entry.value != next.value)
                    .map(|_| entry.identity.clone())
            })
            .collect();
        let order_changed = section == Section::RouteOrder
            && !old
                .sequence
                .iter()
                .filter(|key| new.records.contains_key(*key))
                .eq(new
                    .sequence
                    .iter()
                    .filter(|key| old.records.contains_key(*key)));
        Ok(Comparison::Compared {
            added,
            removed,
            modified,
            order_changed,
        })
    }
}

fn validator() -> Result<&'static jsonschema::Validator, Error> {
    static VALIDATOR: OnceLock<Result<jsonschema::Validator, Error>> = OnceLock::new();
    VALIDATOR
        .get_or_init(|| {
            let schema = strict_json::parse(SCHEMA).map_err(|_| Error::Contract)?;
            jsonschema::draft202012::new(&schema).map_err(|_| Error::Contract)
        })
        .as_ref()
        .map_err(|error| *error)
}

struct Entry {
    identity: Value,
    value: Value,
}

struct RecordIndex {
    records: BTreeMap<String, Entry>,
    sequence: Vec<String>,
}

fn identity(section: Section, record: &Value) -> Value {
    match section {
        Section::Routes | Section::RouteOrder => {
            json!([record["domain"], record["uri"], record["methods"]])
        }
        Section::Schema => {
            let mut parts = ["kind", "connection", "driver", "schema", "table"]
                .iter()
                .map(|field| record[*field].clone())
                .collect::<Vec<_>>();
            if record["kind"] != "table" {
                parts.push(record["name"].clone());
            }
            Value::Array(parts)
        }
        Section::Dependencies => json!([
            record["ecosystem"],
            record["package"],
            record["version"],
            record["source"]["kind"],
            record["source"]["alias"]
        ]),
        Section::Authorization | Section::Migrations => {
            json!([record["kind"], record["reference"]])
        }
    }
}

fn index_records(section: Section, payload: &Value) -> Result<RecordIndex, Error> {
    let mut records = BTreeMap::new();
    let mut sequence = Vec::new();
    for raw in payload["records"].as_array().ok_or(Error::Schema)? {
        let mut record = raw.clone();
        for field in ["methods", "constraint_parameters", "scopes", "features"] {
            if let Some(values) = record.get_mut(field).and_then(Value::as_array_mut) {
                values.sort_by(|a, b| a.as_str().cmp(&b.as_str()));
            }
        }
        record.sort_all_objects();
        let identity = identity(section, &record);
        // String ordering is UTF-8 byte ordering of compact JSON tuples.
        let key = serde_json::to_string(&identity).map_err(|_| Error::Json)?;
        if records
            .insert(
                key.clone(),
                Entry {
                    identity,
                    value: record,
                },
            )
            .is_some()
        {
            return Err(Error::AmbiguousIdentity);
        }
        sequence.push(key);
    }
    Ok(RecordIndex { records, sequence })
}

fn unknown(record: &Value, fields: &[&str]) -> bool {
    fields.iter().any(|field| record[*field].is_null())
}

fn known_source(source: &Value) -> bool {
    source["kind"] != "unknown" && (source["kind"] == "registry" || !source["alias"].is_null())
}

fn validate_semantics(document: &Value) -> Result<(), Error> {
    let sections = &document["sections"];
    for section in Section::ALL {
        let payload = &sections[section.as_str()];
        index_records(section, payload)?;
        for record in payload["records"].as_array().ok_or(Error::Schema)? {
            if section == Section::Schema
                && record["kind"] == "foreign_key"
                && record["columns"].as_array().map(Vec::len)
                    != record["target_columns"].as_array().map(Vec::len)
            {
                return Err(Error::ForeignKeyArity);
            }
            if payload["status"] != "observed" {
                continue;
            }
            let incomplete = match section {
                Section::Routes => {
                    unknown(record, &["middleware", "fallback", "constraint_parameters"])
                        || record["method_semantics"] == "unknown"
                }
                Section::Schema => {
                    (record["kind"] == "column"
                        && unknown(record, &["nullable", "generated", "hidden"]))
                        || (record["kind"] == "index" && unknown(record, &["unique", "primary"]))
                        || (record["kind"] == "foreign_key"
                            && unknown(record, &["on_update", "on_delete"]))
                        || (record["driver"] == "pgsql"
                            && (record["schema"].is_null()
                                || (record["kind"] == "foreign_key"
                                    && record["target_schema"].is_null())))
                }
                Section::Dependencies => {
                    record["scopes"]
                        .as_array()
                        .is_none_or(|scopes| scopes.iter().any(|scope| scope == "unknown"))
                        || record["direct"].is_null()
                        || !known_source(&record["source"])
                        || (!record["replacement"].is_null()
                            && !known_source(&record["replacement"]["source"]))
                }
                _ => false,
            };
            if incomplete {
                return Err(Error::IncompleteEvidence);
            }
        }
    }
    let routes = &sections["routes"];
    let order = &sections["route_order"];
    if routes["status"] == "observed"
        && order["status"] == "observed"
        && routes["scope"] == order["scope"]
    {
        let routes = index_records(Section::Routes, routes)?;
        let order = index_records(Section::RouteOrder, order)?;
        if !routes.records.keys().eq(order.records.keys()) {
            return Err(Error::RouteOrderMismatch);
        }
    }
    Ok(())
}
