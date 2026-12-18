# Project extensions

Everything this project adds to a platform plugin lives here, one directory per plugin:

```text
app/Extensions/
└── Shop/
    ├── Models/Product.php          a model the resolver is pointed at
    ├── ShopExtension.php           schema, registry and event registrations
    ├── Pricing/SupplierPricing.php a strategy replacing the plugin's own
    └── Listeners/NotifyErp.php     a reaction to something the plugin announced
```

Nothing here is ever touched by `composer update` or by `platform:update`. That is the
point: updating a plugin from 1.4 to 1.5 cannot reach into this directory, so the
customisations survive the upgrade.

If a customisation cannot be expressed here and needs an edit inside `vendor/devels/*`,
treat that as a gap in the plugin's extension API and report it rather than editing vendor.

A complete worked example — a Shop product with a supplier code, a pricing strategy and an
order listener; a custom-field model with a section, a field type of its own and a change
log — is in the Starter Kit skeleton's own repository, `tests/Kit/Fixtures/Project/`, with
the config and migrations a project would add. It is the kit's test fixture: `composer
create-project` leaves `tests/Kit` out, so a new project does not carry it.
