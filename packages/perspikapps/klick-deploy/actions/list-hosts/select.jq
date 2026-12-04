# Input: deploy.yml's `hosts` map as JSON. Same rules as listHosts() in
# mcp/lib/deployConfig.mjs: keep both in sync (tests/Fixtures/list-hosts).
def trim_ws: gsub("^\\s+|\\s+$"; "");
def criteria: $selector | split("&") | map(select(. != "" and . != "all") | split("=") | {key: .[0], value: (.[1:] | join("="))});
def wanted: $labels | split(",") | map(trim_ws) | map(select(. != ""));
# `// ""` would also swallow false labels, hence the explicit null checks.
def as_text: if . == null then "" else tostring end;
def label_value: if type == "string" and test(",") then split(",") | map(trim_ws) else . end;

criteria as $criteria
| wanted as $wanted
| [
    to_entries[]
    | ((.value.labels // {}) + {alias: .key}) as $l
    | select(all($criteria[]; ($l[.key] | as_text) == .value))
    | {host: .key}
      + ([$wanted[] as $k | $l[$k] as $v | select($v != null and $v != "") | {key: $k, value: ($v | label_value)}] | from_entries)
  ]
