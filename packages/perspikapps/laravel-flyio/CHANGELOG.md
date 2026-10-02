# Changelog

## 0.1.0

- `FlyAccount` model: polymorphic owner, platform accounts, encrypted token, `ownedBy` / `platform` / `availableTo` scopes.
- `FlyClient`:
  - apps, machines, secrets, IP addresses, volumes, certificates and logs
  - `FlyV1` macaroon and `Bearer` tokens
- `MachineConfig` builder, `FlyRegistry`, and the `BuildKitBuilder` remote builder.
- Actions: `SaveFlyAccount`, `CheckFlyAccount`, and `DeleteFlyAccount` (applications can veto a deletion).
- `FlyAccountPolicy` with global-admin detection.
