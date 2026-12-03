# Bike geometry data

`bikes.csv` is the single source for the reference bikes. Each row is one frame size.
After editing it, run `python3 app/database/tools/build_bikes_sql.py` from the repo root to regenerate
the INSERT block in `seed.sql`, `reseed.sql` and `update_bike_catalogue.sql`.
To load the new catalogue into a running database, run `update_bike_catalogue.sql` once.

## Rules

- Copy numbers from a published geometry chart. Never fill a gap with a guess: leave the cell empty and say why in `data_note`.
- `source_url` is the page the numbers were copied from.
- Lengths are stored as whole millimetres, so half-millimetre values are rounded when the SQL is built.
- `category` is one of `race`, `aero`, `endurance`, `gravel`, `mtb` (the catalogue filter on the site).
- `frame_size` uses the brand's own label (`56`, `M`, `S3`...). Rows are in the brand's size order.

## Where the numbers come from

The current numbers were copied from two geometry databases, [Bike Insights](https://bikeinsights.com) and
[MTB-News Geometrics](https://geometrics.mtb-news.de), which republish the manufacturers' geometry charts.
They have not yet been checked against each manufacturer's own website. Do that before the site launches,
and switch `source_url` to the manufacturer page when you do.

## Coverage (122 frame sizes, 20 models)

| Group | Model | Year | Sizes | Source | Gaps and notes |
|---|---|---|---|---|---|
| road | BMC Teammachine SLR01 | 2023 | 47, 51, 54, 56, 58, 61 | [link](https://bikeinsights.com/bikes/5d99dbc79aff88001737c087-bmc-switzerland-teammachine?version=2023&build=slr01) | Chainstay not listed by source. |
| road | Bianchi Oltre RC | 2025 | 50, 59 | [link](https://bikeinsights.com/bikes/66fc2b13eafe36001aab19c7-bianchi-oltre-rc?build=base&version=2025) | Source lists only two of the sizes (labelled 500 and 590); the rest are still missing. The 500 stack looks low - check against Bianchi before launch. |
| road | Cannondale SuperSix EVO | 2024 | 44, 48, 51, 54, 56, 58, 61 | [link](https://bikeinsights.com/bikes/5b48e33f73697a0014037051-cannondale-bikes-supersix-evo?version=2024&build=lab71) | Complete |
| road | Canyon Aeroad CF SLX | 2024 | 2XS, XS, S, M, L, XL, 2XL | [link](https://bikeinsights.com/bikes/5c1e6da9c66bd50017df9450-canyon-bicycles-aeroad?version=2024&build=cf-slx) | Complete |
| road | Cervelo R5 | 2024 | 48, 51, 54, 56, 58, 61 | [link](https://bikeinsights.com/bikes/626f6fdb439858002590d99f-cervelo-cycles-r5?build=base&version=2024) | Complete |
| road | Colnago V4Rs | 2023 | 42, 45, 48, 51, 53, 55, 57 | [link](https://bikeinsights.com/bikes/63a53497edae89001d6a58e4-colnago-v4rs?version=2023&build=base) | Complete |
| road | Giant TCR Advanced Pro | 2025 | XS, S, M, ML, L, XL | [link](https://bikeinsights.com/bikes/66e9d7816e3dbf001b3a68da-giant-bicycles-tcr-advanced-pro-0?build=base&version=2025) | Complete |
| road | Orbea Orca OMX | 2024 | 47, 49, 51, 53, 55, 57, 60 | [link](https://bikeinsights.com/bikes/5df941a2af64310017ada3cb-orbea-orca?version=2024&build=omx) | Complete |
| road | Pinarello Dogma F | 2025 | 43, 46.5, 50, 51.5, 53, 54, 55, 56, 57.5, 59.5, 62 | [link](https://geometrics.mtb-news.de/bike/pinarello-dogma-f-2025-2025.1780) | Stack, reach and angles copied from source. Chainstay, BB drop and fork offset not verified yet so left empty. |
| road | Scott Addict RC | 2025 | XXS, XS, S, M, L, XL, XXL | [link](https://geometrics.mtb-news.de/bike/scott-addict-rc-2025.1940) | Trail and fork offset not verified yet so left empty. |
| road | Specialized Tarmac SL8 | 2024 | 44, 49, 52, 54, 56, 58, 61 | [link](https://bikeinsights.com/bikes/64d218305cc094001b34f10c-specialized-bicycles-tarmac-sl8?version=2024&build=expert) | Complete |
| road | Trek Domane SL Gen 4 | 2024 | 44, 47, 50, 52, 54, 56, 58, 60, 62 | [link](https://bikeinsights.com/bikes/6a414c7474f204001b4f5aae-trek-bikes-domane?version=2024&build=sl6-gen4) | Source lists several fork offset / trail values per size; the most common one is used. |
| gravel | Cannondale Topstone Carbon | 2024 | XS, S, M, L, XL | [link](https://bikeinsights.com/bikes/5d2a87ba41846700179c8f83-cannondale-bikes-topstone-carbon?version=2024&build=3) | Complete |
| gravel | Canyon Grizl CF SL | 2024 | S, M, L, XL, 2XL | [link](https://bikeinsights.com/bikes/609a678f9fed2b001c027a44-canyon-bicycles-grizl?version=2024&build=cf-sl-8-trail) | Complete |
| gravel | Specialized Diverge Comp Carbon | 2024 | 49, 52, 54, 56, 58, 61 | [link](https://bikeinsights.com/bikes/662d17cde87cf4001bd1240d-specialized-bicycles-diverge?version=2024&build=comp-carbon) | Complete |
| gravel | Trek Checkpoint Gen 3 | 2025 | XS, S, M, ML, L, XL | [link](https://bikeinsights.com/bikes/66ac3664d2ec7f001bc09bc2-trek-bikes-checkpoint-gen-3?version=2025&build=base) | Seat tube angle not published as a plain value (only seat tube exit angle) so it is left empty. |
| mtb | Santa Cruz Hightower | 2025 | S, M, L, XL, XXL | [link](https://geometrics.mtb-news.de/bike/santa-cruz-hightower-2025.1866) | 150 mm rear / 160 mm fork. Low flip-chip setting. Trail and fork offset not listed by source. |
| mtb | Scott Spark RC | 2025 | S, XL | [link](https://bikeinsights.com/bikes/5d80a762bd03a60017b5efa5-scott-sports-spark-rc?build=team-issue&version=2025) | 120 mm rear / 120 mm fork. Source lists only S and XL; M and L still missing. |
| mtb | Specialized Stumpjumper 15 | 2024 | S1, S2, S3, S4, S5, S6 | [link](https://bikeinsights.com/bikes/66860c000350ed001b5c0c90-specialized-bicycles-stumpjumper-15?build=base&version=2024) | 145 mm rear / 150 mm fork. |
| mtb | Trek Fuel EX | 2026 | S, M, L, XL, XXL | [link](https://bikeinsights.com/bikes/60261661f6ff9a00171a197f-trek-bikes-fuel?version=2026&build=ex) | 145 mm rear / 150 mm fork. Effective seat tube angle. |

## Photos

Ten models use the product photos in `app/public/images`. The Orbea Orca OMX, Bianchi Oltre RC and all
gravel and mountain bikes use a neutral illustration (`app/public/images/illustrations`), because the
photos in the repo showed a different model. The mapping is in `tools/build_bikes_sql.py`.

Before launch, make sure you are allowed to use each photo commercially. Brand press kits, or asking the
brand or shop (affiliate programs often provide images), are the safe options.

# Stock builds (`builds.csv`)

The parts each model ships with, per frame size. In **My bikes** a rider picks brand → model → year → size →
build; these parts load as the default, and the rider can change any field. Only their changes are saved
(`my_bikes.parts_json`), so the site can show what is stock and what was changed, and "reset to stock" works.

After editing it, run `python3 app/database/tools/build_builds_sql.py` from the repo root. On a running database,
run `update_bike_builds.sql` once (it also adds the new `my_bikes` columns). Check with `php app/tests/BikePartsTest.php`.

## Rules

- One row per build per frame size. `build_key` is a stable id (lower case, `-`): saved bikes refer to it.
- `brand`, `model` and `frame_size` must match `bikes.csv` for the geometry to link. If the brand sells the build on
  an older chart, put that chart's year in `geometry_year`. A build without a geometry chart still works; the rider
  types stack and reach.
- Part columns are `<part>.<field>`, as defined in `app/src/Services/BikeParts.php` (stem, spacers, handlebar,
  crankset, groupset, saddle, seatpost, wheels, tyres). To add a field, add it there first.
- Copy only what the **brand's own page** states. Leave a cell empty when it is not published.
- When the page is ambiguous (no model year, a stem "6-degree" without a sign), still record it, list the field in
  `unverified` (`;` separated, e.g. `year;stem.angle_deg`) and explain in `data_note`. The site marks those fields.
- The parts library ("Swap for…") is built from these rows: every named part with the values that never change.

## Coverage (checked 2026-12-03)

The numbers were copied from the pages below by an automated page reader. Spot-check a few against the live page
before launch.

| Build | Sizes | Per-size parts | Gaps |
|---|---|---|---|
| [Specialized Tarmac SL8 Expert](https://www.specialized.com/gr/en/tarmac-sl8-expert/p/216955) | 44–61 | stem, bar width, crank, saddle width | Page has no model year (geometry = 2024 chart); stem angle sign; spacers |
| [Giant TCR Advanced Pro 1 Di2 2025](https://www.giant-bicycles.com/us/tcr-advanced-pro-1-di2-2025) | XS–XL | stem, bar width, crank | Stem angle, bar reach/drop, seatpost offset (reversible clamp), spacers |
| [BMC Teammachine SLR 01 FOUR 2026](https://bmc-switzerland.com/products/teammachine-slr-01-four-bikes-bmc-26a-000066) | 47–61 | stem, crank (bar, reach, drop, flare, offset all listed) | Spacers, rim width |
| [Canyon Aeroad CF SLX 7 AXS NSW](https://www.canyon.com/en-gb/aeroad-cf-slx-7-axs-nsw/4495.html) | 2XS–2XL | none published | Stem, bar width and crank per size not on the page; year from image names |
| [Cannondale SuperSix EVO 2 (Gen 5)](https://www.cannondale.com/en/bikes/road/race/supersix-evo/supersix-evo-2) | 44–61 | stem, bar width, crank, seatpost offset | Geometry chart is an image, not yet copied; year from image names |

Not yet added: Trek, Scott and Cervélo publish their parts lists through JavaScript that the page reader could not
see; they need a browser-rendered read.
