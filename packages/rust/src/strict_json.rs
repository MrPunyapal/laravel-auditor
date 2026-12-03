//! Preserve raw number tokens and reject duplicate object members at every depth.
use std::collections::BTreeMap;
use std::fmt;

use serde::de::{self, MapAccess, Visitor};
use serde::{Deserialize, Deserializer};
use serde_json::{Value, value::RawValue};

use crate::Error;

struct Object(BTreeMap<String, Box<RawValue>>);

impl<'de> Deserialize<'de> for Object {
    fn deserialize<D: Deserializer<'de>>(deserializer: D) -> Result<Self, D::Error> {
        struct ObjectVisitor;

        impl<'de> Visitor<'de> for ObjectVisitor {
            type Value = Object;

            fn expecting(&self, formatter: &mut fmt::Formatter<'_>) -> fmt::Result {
                formatter.write_str("a JSON object with unique member names")
            }

            fn visit_map<M: MapAccess<'de>>(self, mut map: M) -> Result<Object, M::Error> {
                let mut members = BTreeMap::new();
                while let Some((key, value)) = map.next_entry::<String, Box<RawValue>>()? {
                    if members.insert(key, value).is_some() {
                        return Err(de::Error::custom("duplicate JSON member"));
                    }
                }
                Ok(Object(members))
            }
        }

        deserializer.deserialize_map(ObjectVisitor)
    }
}

pub(crate) fn parse(input: &str) -> Result<Value, Error> {
    let raw: Box<RawValue> = serde_json::from_str(input).map_err(|_| Error::Json)?;
    convert(&raw, 0)
}

fn convert(raw: &RawValue, depth: usize) -> Result<Value, Error> {
    if depth > 128 {
        return Err(Error::Json);
    }
    let token = raw.get();
    match token.as_bytes().first() {
        Some(b'{') => {
            let object: Object = serde_json::from_str(token).map_err(|_| Error::Json)?;
            let members = object.0.into_iter()
                .map(|(key, raw)| Ok((key, convert(&raw, depth + 1)?)))
                .collect::<Result<serde_json::Map<String, Value>, Error>>()?;
            Ok(Value::Object(members))
        }
        Some(b'[') => {
            let array: Vec<Box<RawValue>> = serde_json::from_str(token).map_err(|_| Error::Json)?;
            let items = array.iter().map(|raw| convert(raw, depth + 1))
                .collect::<Result<Vec<_>, _>>()?;
            Ok(Value::Array(items))
        }
        Some(b'"') => serde_json::from_str::<String>(token).map(Value::String).map_err(|_| Error::Json),
        Some(b't') => Ok(Value::Bool(true)),
        Some(b'f') => Ok(Value::Bool(false)),
        Some(b'n') => Ok(Value::Null),
        // Raw JSON grammar is validated by serde_json. Parsing an integer
        // rejects decimal and exponent tokens, while accepting negative zero.
        _ => token.parse::<i64>().map(Value::from).map_err(|_| Error::Json),
    }
}

#[cfg(test)]
mod tests {
    use super::parse;
    use serde_json::{Value, json};

    #[test]
    fn raw_boundaries() {
        for invalid in [
            r#"{"a":1,"\u0061":2}"#,
            r#"[{"a":1,"a":2}]"#,
            r#"{"\uD800":null}"#,
            r#"{"a":"\uDC00"}"#,
            "1.0", "-0.0", "1e0", "NaN", "01", "true false",
        ] {
            assert!(parse(invalid).is_err(), "accepted {invalid}");
        }
        assert_eq!(parse("-0").unwrap(), json!(0));
        assert_eq!(parse(r#""\uD83D\uDE00""#).unwrap(), json!("😀"));
        assert_eq!(parse(r#"{"value":"1.0e3"}"#).unwrap(), json!({"value":"1.0e3"}));
    }

    #[test]
    fn shared_raw_cases() {
        // Repository-only test; package verification builds the library without tests.
        let path = std::path::Path::new(env!("CARGO_MANIFEST_DIR"))
            .join("../../conformance/invalid-json.json");
        let cases: Value = serde_json::from_str(&std::fs::read_to_string(path).unwrap()).unwrap();
        let cases = cases.as_array().unwrap();
        assert!(!cases.is_empty());
        for case in cases {
            let input = case["input"].as_str().unwrap();
            let actual = if parse(input).is_err() { "invalid" } else { "valid" };
            assert_eq!(case["expected"], actual, "{}", case["id"]);
        }
    }
}
