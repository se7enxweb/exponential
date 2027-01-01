## 2026-12-31: Removing a VAT type reaches every product

### Fixed

- Fixed: Removing a VAT type that more than 50 products used left some of them with the removed type. Every product gets the default VAT type of its class now.
- Fixed: Removing a VAT type changes only the versions that have it. Older versions and drafts with another VAT type were overwritten with the value of the published version, and a draft with the removed type kept it when the published version had another one.
- Fixed: While a product class is being edited, its products get the default VAT type of the stored class, not of the unfinished change.
