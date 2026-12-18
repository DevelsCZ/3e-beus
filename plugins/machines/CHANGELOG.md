# Changelog

All notable changes to this package are recorded here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package uses
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Write every change under **Unreleased** as part of the change itself; the release moves
it under the new version.

## [Unreleased]

### Added

- The first version of Machines: the machine park of Nástrojárna BEUS — machines by group
  ("CNC stroje a měření", "Klasické stroje") with a photo, a kind and their figures, kept in
  the administration's "Stroje" list in the order the site shows them.
- `Machines::active()` and `Machines::grouped()`, and the `Contracts\Models\Machine` contract
  the site reads a machine through.
- The editor block "Strojní vybavení" (`machines.park`), which draws every active machine by
  group, the first one open, a click opening another.
