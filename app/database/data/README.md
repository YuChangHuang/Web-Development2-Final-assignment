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
- `year` is the first model year of the chart; `year_to` (optional) is the last year it applies to.
- `frame_size` uses the brand's own label (`56`, `M`, `S3`...). Rows are in the brand's size order.

## Where the numbers come from

The current numbers were copied from two geometry databases, [Bike Insights](https://bikeinsights.com) and
[MTB-News Geometrics](https://geometrics.mtb-news.de), which republish the manufacturers' geometry charts.
They have not yet been checked against each manufacturer's own website. Do that before the site launches,
and switch `source_url` to the manufacturer page when you do.

## Coverage (903 frame sizes, 140 models, 19 brands, model years 2019–2026)

Road bikes from 2019 to 2026 for the main brands. A new frame generation is its own model, named with its first
year, e.g. `Scultura (2022)`. When later years keep the same chart, the row covers them through `year_to`
(`data_note` says which year pages were compared). Rows whose source numbers looked wrong were left out, not
guessed (see Known gaps).

| Brand | Models (years) | Sizes |
|---|---|---|
| BMC | Roadmachine (2019) 2019, Roadmachine (2020) 2020–2023, Roadmachine (2024) 2024–2026, Teammachine ALR (2019) 2019, Teammachine SLR01 2020–2024, Teammachine SLR01 Gen 5 2026, Timemachine Road 01 2020 | 41 |
| Bianchi | Infinito (2019) 2019, Infinito (2026) 2026, Infinito CV (2021) 2021–2025, Oltre (2023) 2023–2025, Oltre RC 2025, Oltre Race (2026) 2026, Oltre XR4 Disc (2020) 2020, Oltre XR4 rim brake (2021) 2021, Specialissima (2021) 2021, Specialissima (2024) 2024, Sprint 2020–2026 | 69 |
| Cannondale | CAAD13 2020–2022, SuperSix EVO 2023–2025, SuperSix EVO Gen 3 2020–2022, SuperSix EVO Gen 5 2026, Synapse Alloy (2020) 2020–2021, Synapse Alloy (2023) 2023–2024, Synapse Carbon (2021) 2021, Synapse Carbon (2022) 2022, Synapse Carbon (2025) 2025, SystemSix 2019–2021, Topstone Carbon 2024 | 77 |
| Canyon | Aeroad CF SLX 2021–2026, Aeroad CF SLX (2020) 2020, Endurace CF (2026) 2026, Grizl CF SL 2024, Ultimate CF SL (2019) 2019–2022, Ultimate CF SL (2024) 2024–2026 | 40 |
| Cervelo | Caledonia-5 2021–2023, R5 2022–2024, S5 (2019) 2019–2022 | 17 |
| Colnago | C64 (2020) 2020, C68 Road (2022) 2022, C72 (2026) 2026, Concept (2019) 2019, Steelnovo (2026) 2026, V2R (2019) 2019, V3 (2019) 2019, V3Rs (2020) 2020, V4 (2026) 2026, V4Rs 2023, V5Rs (2025) 2025, Y1Rs (2024) 2024 | 84 |
| Cube | Agree C:62 Race (2023) 2023–2025, Agree C:62 SL (2019) 2019, Attain (2021) 2021, Attain (2025) 2025, Litening Aero (2023) 2023, Litening Air (2022) 2022–2026, Litening C:68X (2021) 2021 | 44 |
| Factor | Monza (2025) 2025, O2 (2019) 2019–2025, O2 VAM (2023) 2023–2024, One (2021) 2021, One (2026) 2026, Ostro VAM (2021) 2021–2026 | 38 |
| Giant | Defy Advanced (2019) 2019–2023, Defy Advanced (2024) 2024–2026, Propel Advanced (2023) 2023–2026, TCR Advanced (2019) 2019–2020, TCR Advanced (2021) 2021–2024, TCR Advanced Pro 2025 | 35 |
| Lapierre | Aircode DRS (2021) 2021–2023, Aircode SL Ultimate (2020) 2020, Pulsium (2023) 2023, Pulsium (2025) 2025, Xelius DRS (2025) 2025–2026, Xelius SL (2020) 2020, Xelius SL (2022) 2022–2023 | 36 |
| Merida | Reacto (2019) 2019, Reacto (2020) 2020, Reacto (2021) 2021–2026, Scultura (2019) 2019–2021, Scultura (2022) 2022–2025, Scultura Endurance (2026) 2026 | 38 |
| Orbea | Avant (2021) 2021, Orca (2019) 2019, Orca (2021) 2021, Orca Aero (2020) 2020–2021, Orca Aero (2022) 2022–2023, Orca OMX 2024–2026 | 42 |
| Pinarello | Dogma F 2024–2026, Dogma F (2021) 2021–2023, Dogma F12 2020 | 35 |
| Ridley | Falcn (2023) 2023, Fenix SL Disc (2019) 2019, Fenix SLA Disc (2020) 2020, Fenix SLiC (2021) 2021, Helium SL (2023) 2023, Helium SLX (2022) 2022, Noah Fast (2025) 2025–2026, Noah Fast Disc (2020) 2020 | 45 |
| Santa Cruz | Hightower 2025 | 5 |
| Scott | Addict (2019) 2019, Addict (2022) 2022–2024, Addict (2026) 2026, Addict RC 2025, Addict RC (2020) 2020–2023, Foil (2019) 2019, Foil RC (2023) 2023–2024, Spark RC 2025 | 51 |
| Specialized | Aethos 2021–2023, Aethos (2026) 2026, Allez Sprint Comp 2019, Allez Sprint Disc 2021, Allez Sprint Frameset 2022–2023, Diverge Comp Carbon 2024, Roubaix (2019) 2019, Roubaix (2020) 2020–2022, Roubaix SL8 2024–2026, Stumpjumper 15 2024, Tarmac SL6 2019–2021, Tarmac SL7 2021–2023, Tarmac SL8 2024–2026, Venge 2020 | 91 |
| Trek | Checkpoint Gen 3 2025, Domane AL (2019) 2019, Domane SL Gen 4 2024, Emonda SLR 2023, Fuel EX 2026, Madone SLR Gen 6 2019–2020, Madone SLR Gen 7 2023–2024, Madone SLR Gen 8 2025 | 57 |
| Wilier | Cento1 Air (2020) 2020, Cento10 (2020) 2020–2021, Filante ID2 (2026) 2026, Filante SL (2023) 2023–2026, Filante SLR (2021) 2021–2023, GTR Team (2025) 2025, Garda (2025) 2025, Gran Turismo SL (2024) 2024, Verticale SLR (2024) 2024, Zero SL (2021) 2021 | 58 |

### Known gaps (checked 2026-12-04)

- Cervélo: R5 2019–2021 and 2025–2026, S5 2023+ (source sizes did not line up), Soloist.
- Trek: Madone Gen 6 2021–2022 (the source lists no page for those years), Émonda 2019–2020, Domane SL 2019.
- Giant: Propel 2019–2021.
- Canyon: Ultimate 2023 and 2025 (only angles and wheelbase kept for 2024–2026), Endurace 2019–2023.
- Cannondale: SuperSix EVO 2019. Specialized: Venge 2019, Aethos 2024–2025.
- Pinarello: Prince and X series. Orbea: Orca 2020 and 2022. Scott: Foil 2020–2021.
- Merida: Scultura Endurance 2023–2025. BMC: Timemachine Road 2021+.
- Ridley: Noah 2019 (sizes shifted against the Fast Disc chart), Falcn RS 2026 (reach looked wrong).
- Colnago: Master (no head angle) and C-RS (one size only). Lapierre: Pulsium 2026 (one size), Sesnium.
- Many older charts have no trail or fork offset; those cells are empty.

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
