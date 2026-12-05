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

## Coverage (1394 frame sizes, 215 models, 25 brands, model years 2019–2027)

Road bikes from 2019 to 2026 for the main brands. When later years keep the same chart, one row covers them
through `year_to` (`data_note` says which year pages were compared). When a brand sold several generations under
one name, each generation's name ends with its years, e.g. `Scultura (2022–2025)`, so riders can tell them apart.
Where a brand's own page could be read (Trek's bike archive, Scott, Bianchi, Cervélo, Canyon, Pinarello), its chart
was used or compared, and `source_url` points to it. Rows whose numbers looked wrong were left out, not guessed.

| Brand | Models (years) | Sizes |
|---|---|---|
| Argon 18 | Krypton 2023, Nitrogen 2026, Sum 2026 | 18 |
| BMC | Roadmachine (2019), Roadmachine (2020–2023), Roadmachine (2024–2026), Teammachine ALR 2019, Teammachine R 01 2024, Teammachine SLR01 2020–2024, Teammachine SLR01 Gen 5 2026, Timemachine Road 01 2020 | 47 |
| Bianchi | Infinito (2019), Infinito (2026), Infinito CV 2021–2025, Oltre 2023–2025, Oltre RC 2025, Oltre Race 2026, Oltre XR4 Disc 2020, Oltre XR4 rim brake 2021, Specialissima (2021), Specialissima (2024–2026), Sprint 2020–2026 | 73 |
| Cannondale | CAAD Optimo (2022–2023), CAAD13 2020–2022, SuperSix EVO 2023–2025, SuperSix EVO Gen 3 2020–2022, SuperSix EVO Gen 5 2026, Synapse Alloy (2019–2021), Synapse Alloy (2023–2024), Synapse Carbon (2019–2021), Synapse Carbon (2022), Synapse Carbon (2025), SystemSix 2019–2021, Topstone Alloy 2019–2026, Topstone Carbon 2024 | 88 |
| Canyon | Aeroad CF SLX (2020), Aeroad CF SLX (2021–2026), Endurace AL (2019–2021), Endurace AL (2024–2025), Endurace CF (2019–2020), Endurace CF (2024), Endurace CF (2026), Grail AL (2019–2022), Grail CF (2023–2025), Grizl CF SL 2024, Ultimate CF SL (2019–2022), Ultimate CF SL (2024–2026), Ultimate CFR 2025–2026 | 90 |
| Cervelo | Aspero 2020–2026, Caledonia-5 2021–2023, R5 (2020), R5 (2022–2024), R5 (2025–2026), S5 (2019–2022), S5 (2023–2026), Soloist (2023–2025), Soloist (2026) | 53 |
| Colnago | C64 2020, C68 Road 2022, C72 2026, Concept 2019, Steelnovo 2026, V2R 2019, V3 2019, V3Rs 2020, V4 2026, V4Rs 2023, V5Rs 2025, Y1Rs 2024 | 84 |
| Cube | Agree C:62 Race 2023–2025, Agree C:62 SL 2019, Attain (2021), Attain (2025), Litening Aero 2023, Litening Air 2022–2026, Litening C:68X 2021 | 44 |
| Factor | Monza 2025, O2 2019–2025, O2 VAM 2023–2024, One (2021), One (2026), Ostro VAM 2021–2026 | 38 |
| Felt | AR (2021–2023), Breed (2019–2024), FR (2020–2023), FR (2024), VR (2021–2025) | 33 |
| Focus | Izalco Max (2020), Izalco Max (2024–2025) | 14 |
| Giant | Contend (2020–2025), Contend (2021–2027), Defy Advanced (2019–2023), Defy Advanced (2024–2027), Propel Advanced (2019–2022), Propel Advanced (2023–2026), Propel Advanced (2027), Revolt (2020–2021), Revolt (2022–2025), Revolt Advanced (2023–2024), TCR Advanced (2019–2020), TCR Advanced (2021–2024), TCR Advanced Pro 2025–2027 | 76 |
| Lapierre | Aircode DRS 2021–2023, Aircode SL Ultimate 2020, Pulsium (2023), Pulsium (2025), Xelius DRS 2025–2026, Xelius SL (2020), Xelius SL (2022–2023) | 36 |
| Look | 765 Optimum 2023–2026, 785 Huez (2019–2020), 785 Huez (2024–2026), 795 Blade (2020–2023), 795 Blade (2025–2026) | 26 |
| Merida | Reacto (2019–2020), Reacto (2021–2026), Reacto Lite (2019–2020), Scultura (2019–2021), Scultura (2022–2026), Scultura Endurance 2021–2026 | 38 |
| Orbea | Avant 2021, Orca (2019), Orca (2021), Orca Aero (2020–2021), Orca Aero (2022–2023), Orca OMX 2024–2026, Terra (2022–2024), Terra (2025–2026) | 54 |
| Pinarello | Dogma F (2021–2023), Dogma F (2024–2026), Dogma F12 2020, Dogma X 2023–2025, F 2023–2025, Prince 2021, X9 2025 | 73 |
| Ridley | Falcn 2023, Fenix SL Disc 2019, Fenix SLA Disc 2020, Fenix SLiC 2021, Helium SL 2023, Helium SLX 2022, Noah Fast 2025–2026, Noah Fast Disc 2020 | 45 |
| Rose | Backroad (2025–2026), Backroad AL (2020–2024), X-Lite (2020), X-Lite 06 2025 | 27 |
| Santa Cruz | Hightower 2025 | 5 |
| Scott | Addict (2019), Addict (2022–2024), Addict (2026), Addict Gravel (2022–2025), Addict Gravel (2026–2027), Addict RC (2020–2023), Addict RC (2025–2026), Foil 2019, Foil RC 2023–2026, Spark RC 2025, Speedster (2022–2023) | 70 |
| Specialized | Aethos 2021–2025, Aethos 2 2026, Allez (2019–2022), Allez (2023–2026), Allez Sprint Comp 2019, Allez Sprint Disc 2019–2021, Allez Sprint Frameset 2021–2025, Crux (2019–2020), Crux (2022–2026), Crux 5 2027, Crux DSW 2025, Diverge (2019–2020), Diverge 4 2026, Diverge (2021–2025), Diverge E5 (2021–2026), Diverge STR 2023, Roubaix (2019), Roubaix (2020–2022), Roubaix SL8 2024–2026, Ruby (women's), Stumpjumper 15 2024, Tarmac SL6 2019–2022, Tarmac SL7 2021–2025, Tarmac SL8 2024–2026, Tarmac SL9 2026, Venge 2019–2020 | 169 |
| Trek | Checkpoint Gen 1 2019–2022, Checkpoint Gen 2 2022–2025, Checkpoint Gen 3 2025–2026, Domane AL (2019–2024), Domane AL Disc (2021–2025), Domane SL Gen 3-4 2019–2025, Domane SL Gen 5 2026, Emonda ALR (2019–2022), Emonda ALR (2023–2025), Emonda SLR (2019–2020), Emonda SLR (2021–2023), Fuel EX 2026, Madone SLR Gen 6 2019–2022, Madone SLR Gen 7 2023–2024, Madone SLR Gen 8 2025–2026 | 108 |
| Van Rysel | EDR AF (2025–2026), EDR CF (2021–2023), GRVL AF 2025, NCR AF 2024, RCR-R 2025 | 27 |
| Wilier | Cento1 Air 2020, Cento10 2020–2021, Filante ID2 2026, Filante SL 2023–2026, Filante SLR 2021–2023, GTR Team 2025, Garda 2025, Gran Turismo SL 2024, Verticale SLR 2024, Zero SL 2021 | 58 |

### Known gaps (checked 2026-12-04)

- Cervélo: R5 2019 and 2021, Caledonia-5 2024+ (the plain Caledonia shares the Caledonia-5 chart, so it is not listed twice). Trek: Madone 2019 size 47 front center.
- Canyon: Ultimate 2023, Endurace CF 2021–2023 and 2025.
- Cannondale: SuperSix EVO 2019.
- Pinarello: the Prince ended after 2022 (replaced by the F series in 2023); Prince 2020 and 2022 charts not found. X series other than X9, F series 2026.
- Orbea: Orca 2020 and 2022. Scott: Foil 2020–2022.
- BMC: Timemachine Road 2021+, Teammachine R 2025–2026.
- Ridley: Noah 2019 (sizes shifted against the Fast Disc chart), Falcn RS 2026 (reach looked wrong).
- Colnago: Master (no head angle) and C-RS (one size only). Lapierre: Pulsium 2026 (one size), Sesnium.
- Many older charts have no trail or fork offset; those cells are empty.

## Full geometry chart (added 2026-12-05)

Besides the base columns, each size can carry the rest of the published chart: `seat_tube_mm` with
`seat_tube_measure` (`c-t` centre to top, `c-c` centre to centre, `c-tt` centre to top-tube junction, empty when
the source does not say), `top_tube_eff_mm`, `head_tube_mm`, `bb_height_mm`, `standover_mm`, `fork_length_mm`,
`tyre_mm` (stock tyre), `tyre_max_mm` (clearance) and `detail_source_url`. Trail, wheel flop and stack-to-reach are
worked out on the page from the published numbers and shown as calculated values, never stored.

How the details were collected:
- Bike Insights pages carry their data in the page's `__NEXT_DATA__` JSON (published values in `frame`, `fork`,
  `base_build`; Bike Insights' own calculations in `calculated`, which are not used). The cloud shell cannot reach the
  site, so the pages were read in a browser and copied as plain text.
- `sources/bikeinsights_existing.json` holds the pages of models already in the catalogue.
  `sources/new_*.txt` hold the charts of newly added models as text blocks (`## page|build|type|material|brand page|sum=N`
  then one CSV line per size). `sum` is the total of all numbers in the block; `tools/geometry_blocks.py` checks it so a
  copy slip is caught. `sources/new_models.csv` names each new model, its years, category, sizes to skip and cells
  to blank, with a note.
- `tools/merge_geometry_details.py` fills empty cells of existing rows (matched by size label and stack/reach) and
  appends the new models. Run it on the catalogue without details, then `build_bikes_sql.py`.
- Some pages mix cm, inches and mm. Each value is checked against a plausible millimetre range and converted
  (x10 or x25.4) or dropped if no unit makes sense. Values that repeat the size label, garbled offsets, a seat angle
  equal to the head angle, and tyre clearance below the stock tyre are left out.

Newly added models (2026-12-05) have geometry only: no product photo yet (the line drawing is shown) and no stock build.

## Photos

Every photo is a studio product shot: whole bike, drive side, plain white background. Most come from the
brand's own site or bike archive; where the brand no longer shows an older model, the photo comes from a
retailer's product page (Bike24, Excel Sports, Tredz, Mantel, Velodrom, BikeTiresDirect, Bikeinn, UK and US brand dealers) and `bike_photos.csv`
names that page.

- `app/public/images/*.webp`: the first ten photos (mapped in `tools/build_bikes_sql.py`, `PHOTOS`).
- `app/public/images/bikes/*.webp`: the rest, listed in `bike_photos.csv` with the brand page (or Cannondale
  dealer book) each one came from. All are normalised to 1200x750 WebP: background lifted to pure white,
  bike trimmed and centred with the same margin, so cards line up.
- A model with no photo yet gets a neutral illustration (`app/public/images/illustrations`) rather than a
  photo of a different bike. Older model years use a photo of that generation, not of the newest bike.

To add one: put a white-background side photo in `app/public/images/bikes/`, add a row to
`bike_photos.csv`, and run `python3 app/database/tools/build_bikes_sql.py`.

Before launch, make sure you are allowed to use each photo commercially. Brand press kits, or asking the
brand or shop (affiliate programs often provide images), are the safe options. `bike_photos.csv` keeps
the source of each photo so this can be checked.

# Stock builds (`builds.csv`)

The parts each model ships with, per frame size. In **My bikes** a rider picks brand → model → year → size →
build; these parts load as the default, and the rider can change any field. Only their changes are saved
(`my_bikes.parts_json`), so the site can show what is stock and what was changed, and "reset to stock" works.

After editing it, run `python3 app/database/tools/estimate_builds.py` and then
`python3 app/database/tools/build_builds_sql.py` from the repo root. On a running database,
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
- Estimates (decided 2026-12-04): riders need stem length, bar width and crank length for the sizing report, and
  many brands do not publish them per size (Cannondale before 2025, Wilier, Cube, Lapierre, some older Trek and
  Merida sizes). `tools/estimate_builds.py` fills those three cells, and only those, with a typical value for the
  size: first the same brand, model and size in the nearest year the brand did publish, then the same brand's bikes
  with stack and reach within 10 mm, then bikes of the same category from all brands within 12 mm (25 mm at the ends
  of the range). Values go up with frame size. The field is listed in `estimated` and `data_note` ends with
  "Estimated (not published by …)" and the basis. The site shows "estimate · check", the sizing report says which
  numbers were estimates, and estimates never enter the parts library. Never type an estimate by hand: leave the
  cell empty and rerun the script.

## Coverage (checked 2026-12-03, Specialized, Trek, Giant, Canyon and Scott 2026-12-04)

The numbers were copied from the pages below by an automated page reader. Spot-check a few against the live page
before launch.

| Build | Sizes | Per-size parts | Gaps |
|---|---|---|---|
| [Giant TCR Advanced Pro 1 Di2 2025](https://www.giant-bicycles.com/us/tcr-advanced-pro-1-di2-2025) | XS–XL | stem, bar width, crank | Stem angle, bar reach/drop, seatpost offset (reversible clamp), spacers |
| [BMC Teammachine SLR 01 FOUR 2026](https://bmc-switzerland.com/products/teammachine-slr-01-four-bikes-bmc-26a-000066) | 47–61 | stem, crank (bar, reach, drop, flare, offset all listed) | Spacers, rim width |
| BMC 2027 range: Teammachine SLR 01 ONE–SEVEN, Teammachine R 01 ONE–FIVE, Roadmachine 01 ONE–THREE (16 bikes) | 47–61 | stem length and angle, bar width (hoods), crank, seatpost offset, all from BMC's geometry table | Page has no model year (product codes say 27A); bar reach/drop differ between spec line and geometry table on some bars (marked unverified); Speedmachine (triathlon) not included; spacers |
| [Canyon Aeroad CF SLX 7 AXS NSW](https://www.canyon.com/en-gb/aeroad-cf-slx-7-axs-nsw/4495.html) | 2XS–2XL | none published | Stem, bar width and crank per size not on the page; year from image names |
| Cannondale current range: SuperSix EVO Gen 5 LAB71 / LAB71 SL / 1 / 1 SL / 2 / 3 / 4 / 5 (two versions of 4 and 5), SuperSix EVO 6 and LAB71 Team (Gen 4 frame), Synapse LAB71 / Carbon 1 / 2 / 3 / 4 / 5 (19 bikes) | 44–61 | stem, bar width (or one-piece bar size), crank, seatpost offset | Page has no model year; Gen 4 bikes linked to the 2023 SuperSix EVO chart and Synapse to the 2025 chart; LAB71 Team lists no per-size parts; spacers not listed |
| Specialized bike archive (specialized.com/us/en/bike-archive), model years 2019–2026: Tarmac SL6 / SL7 / SL8, Roubaix (2019), Roubaix (2020–2022), Roubaix SL8, Aethos, Venge, Allez Sprint (141 complete bikes incl. S-Works, LTD and team editions) | every size on the page that is in the catalogue chart | per size: stem length, bar width, crank length, saddle width; groupset, chainrings, cassette, cockpit, saddle, seatpost and offset, wheels, tyres | Matched to a catalogue chart by model name, then checked by stack and reach. 2019 and some 2020 archive pages list no components, so only the per-size cockpit, crank and saddle width are filled. Skipped: 3 pages whose parts list contradicts their title (2021 S-Works Aethos Dura-Ace, 2021 S-Works Tarmac SL7 Sagan, 2020 S-Works Tarmac SL6 Disc Dura-Ace) and 4 2026 Roubaix SL8 pages already stored from the current range. Catalogue years widened where the archive shows the same frame: Aethos to 2025, Tarmac SL7 to 2025, Tarmac SL6 to 2022, Venge from 2019, Allez Sprint Disc from 2019, Allez Sprint Frameset 2021–2025 |
| Specialized bike archive, second batch (2026-12-05): Allez (2019–2022), Allez (2023–2026), Allez Sprint, Crux (2019–2020), Crux (2022–2026), Diverge (2019–2020), Diverge (2021–2025), Diverge E5 (2021–2026), Diverge 4, Ruby (84 complete bikes incl. S-Works, LTD and women's editions) | every size on the page that is in the catalogue chart | per size: stem length, bar width, crank length, saddle width; groupset, chainrings, cassette, cockpit (bar reach/drop/flare), saddle, seatpost and offset, wheels and inner width, tyres | Pages collected in the browser into `sources/builds_specialized_archive.json` and turned into rows by `tools/import_archive_builds.py`. Each page was matched to a catalogue chart by stack and reach (at least 4 sizes and 75% of the page's sizes within tolerance). Stem "N-degree rise" is stored as N and marked unverified. Sizes the chart lacks (Diverge 44 and 64, Ruby 58) are left out. Not added: 2020 alloy/carbon Diverge (no chart match), 2019 Diverge E5 (alloy, no chart), 2022 Diverge Pro/S-Works and Comp Carbon (2 of 6 sizes match), 2020–2021 Crux (4 of 7). Catalogue renamed/widened where the archive shows the same chart: `Allez (2019–2020)` → `Allez (2019–2022)`, `Crux (2020)` → `Crux (2019–2020)`, `Crux (2022–2025)` → `Crux (2022–2026)`, `Diverge E5 (2022–2026)` → `Diverge E5 (2021–2026)`, `Diverge Comp Carbon` (2024) → `Diverge (2021–2025)` |
| Specialized Tarmac SL9, 2026: all 8 complete bikes ([S-Works RED](https://www.specialized.com/us/en/s-works-tarmac-sl9-sram-red-axs/p/4293533), S-Works Dura-Ace, S-Level RED / Dura-Ace, Expert Force / Ultegra, Comp Rival / 105 Di2) | 44–61 | stem, bar width, crank, saddle width | Page has no model year; spacers; stem angle on one-piece cockpits |
| Specialized Aethos 2, 2026: all 6 complete bikes (S-Works RED / Dura-Ace, Pro Force / Ultegra, Expert Force / Ultegra) | 49–61 | stem, bar width, crank, saddle width | Page has no model year; spacers; seatpost offset |
| Specialized Roubaix SL8, current range on the 2024–2026 chart: all 7 complete bikes (S-Works RED / Dura-Ace, Pro, Expert, Comp, Sport, Tiagra) | 44–61 (Sport and Comp also 64) | stem, bar width, crank, saddle width | Page has no model year; Future Stem angle; spacers. S-Works RED stem says "6-degree rise" (stored +6°, marked unverified) |
| Trek bike archive (archived trekbikes.com product pages), model years 2019–2025: Domane SL / SLR 2019–2025, Émonda SLR 2019–2021, Madone SLR 2020, Madone SLR Gen 7 (77 complete bikes) | every size on the page that is in the catalogue chart | per size: stem length, bar width (and reach/drop), crank length, saddle width; groupset, chainrings, cassette, cockpit, saddle, seatpost and offset, front wheel, tyres | Matched to a catalogue chart by model name and year, then checked by stack and reach. Pages Trek lists under several model years are stored once with that year range. Madone Gen 7 pages show no year (stored as 2023, year marked unverified). 2019 pages give no per-size stem, bar or crank sizes. Where Trek lists alternative parts for a size (cassette, saddle, tyres, bar), the first is stored and marked unverified. Skipped: 8 2019 Madone SLR pages (their stack and reach match the Gen 6 chart in only 2 of 7 sizes). Domane SL Gen 3-4 widened to 2019 (same stack and reach on the 2019–2020 pages). Not found yet: Émonda 2022–2023, Madone 2021–2022 and 2024 complete bikes (no complete-bike page found in Trek's archive) |
| Trek bike archive, second batch (2026-12-05): Checkpoint Gen 1 / Gen 2 / Gen 3 (ALR, SL, SLR), Domane AL (2019–2024), Domane AL Disc (2021–2025), Émonda ALR (46 complete bikes incl. women's) | every size on the page that is in the catalogue chart | per size from Trek's spec list: stem length, bar width, crank length, saddle width; stem angle, bar reach/drop, chainrings, groupset, cassette, saddle, seatpost and offset, wheels, tyres | Read from Trek's own product API (`api.trekbikes.com/occ/v2/us/products/<id>/specifications` and `/sizing`) for every page the bike archive lists under 2019–2025, parsed in the browser into `sources/builds_trek_archive.json` and added by `tools/import_parsed_builds.py`. A page listed under several years is stored once with that range. Matched to a chart by stack and reach. 2019 Checkpoint / Domane AL 4 / Émonda ALR 4 pages have no spec list, so they are not added; Checkpoint AL 3/4 match no catalogue chart. Catalogue renamed/widened to match: `Domane AL` → `Domane AL (2019–2024)` (the rim-brake Domane AL 2 kept that chart to 2024), `Domane AL Gen 4` → `Domane AL Disc (2021–2025)` (Gen 3 disc bikes use the same chart), `Emonda ALR (2023)` → `Emonda ALR (2023–2025)`, Checkpoint Gen 2 → 2022–2025 |
| Trek Madone Gen 8, current range: all 9 complete bikes (SLR 9 AXS / 9 AXS 1x / 9 Di2 / 7 AXS / 7 Di2, SL 7 / 6 AXS / 5 Pro / 5) | XS–XL | stem, bar width, crank, saddle width, bar reach/drop | Page has no model year; Trek lists two crank lengths for some sizes (most size-specific stored, marked unverified); spacers |
| Trek Domane Gen 5, current range: all 9 complete bikes (SLR 9 AXS / 9 AXS 1x / 9 Di2 / 7 AXS / 7 Di2, SL 7 AXS 1x / 6 AXS / 5 / 4) | XS–XL | stem, bar width and rise, crank | Page has no model year; SLR linked to the SL Gen 5 chart (Trek's chart is not text; same-geometry assumption); spacers |
| Trek Checkpoint SL Gen 3, current range: 4 complete bikes (SL 7 AXS, SL 6 AXS Pro, SL 6 AXS, SL 5 AXS) | XS–XL | stem, bar width, crank | Page has no model year; stem angle sign (stored −7°, unverified); ALR (alloy) versions not added |
| Giant bike archive (giant-bicycles.com product pages), model years 2019–2026: TCR Advanced / SL / Pro, Defy Advanced / SL / Pro, Propel Advanced / SL / Pro (112 complete bikes) | every size on the page that is in the catalogue chart | per size from Giant's geometry table: stem length, bar width, crank length; groupset, chainrings, cassette, cockpit, saddle, seatpost and offset, wheels, tyres | Matched to a catalogue chart by model family and stack/reach (all sizes within 1 mm). Where the spec list gives two bar widths per size the smaller (hoods) is stored and the drops width goes in the note; widths written in cm are converted. If the spec list and geometry table disagree on bar width the value is marked unverified. TCR 2019–2020 XS is not in the catalogue chart, so it is left out. Propel Advanced widened to 2019 (same stack and reach on the 2019 pages) and renamed `Propel Advanced (2019–2022)` |
| Giant bike archive, second batch (2026-12-05): Contend 1/3 and Contend AR 1–4, Revolt 2, Revolt Advanced 0–3 and Advanced Pro (54 complete bikes, 2019–2025) | every size on the page that is in the catalogue chart | per size from Giant's geometry table: stem length, bar width, crank length; stem, bar, groupset, chainrings, cassette, saddle, seatpost and offset, wheels, tyres | Pages found with the archive search (`/us/archive?keyword=`), opened one at a time in the browser, parsed into `sources/builds_giant_archive.json` and added by `tools/import_parsed_builds.py`. Matched to a chart by stack and reach (every listed size within 2 mm). Contend AR uses the `Contend (2021–2027)` chart; the alloy Contend 1/3 kept the older chart to 2025, so `Contend (2020)` was renamed `Contend (2020–2025)`. 2023–2024 Revolt Advanced pages go to `Revolt Advanced (2023–2024)`, which has no XS. Not added: 2019 Contend (chart not in the catalogue), Revolt X (suspension fork, other chart), Revolt Advanced Pro FF and framesets (no parts), E+ bikes |
| Merida bike archive (merida-bikes.com/en/bike/archive/…), model years 2019–2026: Reacto CF4/CF5, Reacto Lite (aluminium, 2019–2020), Scultura CF2 (2019–2021), Scultura CF3/CF5 V (2022–2026), Scultura Endurance CF3 (2021–2026) (141 complete bikes) | every size on the page that is in the catalogue chart | per size from Merida's spec text (2020 on): stem length, bar width, crank length; stem angle, cockpit, groupset, chainrings, cassette, saddle, seatpost and setback, wheels and inner width, tyres. 2019 pages list no per-size sizes, so those builds carry model-level parts only | Matched by model family and stack/reach (all but one size within 1 mm). Sizes Merida's list leaves out (usually 3XS) stay empty and the note says so. Stem angles written without a sign are stored negative and marked unverified. Not added: Reacto CF2 2019–2020, Scultura CF4 2019–2021 and Scultura Endurance LITE (charts not in the catalogue), aluminium Scultura 2022 and 2024 (outside the CF2 chart's years). The catalogue was adjusted to match Merida's archive: `Reacto (2019)` → `Reacto (2019–2020)`, `Reacto (2020)` → `Reacto Lite (2019–2020)` (it is the aluminium frame's chart), `Scultura (2022–2025)` → `Scultura (2022–2026)`, Scultura Endurance → 2021–2026 |
| Cannondale dealer books 2019, MY20, 2021, CY22, CY23, CY24 (PDF catalogues Cannondale published for dealers; URLs in `source_url`): SystemSix 2019–2021, SuperSix EVO Gen 3 2020–2022, SuperSix EVO (Gen 4) 2023–2024 incl. LAB71, CAAD13 2020–2021, Synapse Carbon 2019–2022, Synapse alloy 2019–2020 and 2023–2024, Topstone Carbon 2024 (123 complete bikes) | sizes listed for the bike that are in the catalogue chart | model-level only: stem model and angle, cockpit, handlebar, crankset and chainrings, groupset and cassette, saddle (width when given), seatpost and offset, wheels and inner width, tyres. The books list no per-size stem length, bar width or crank length | The 2019, MY20 and 2021 books have geometry tables, which match the catalogue charts within 1 mm; CY22–CY24 books have none, so bikes are matched by model name, year and size list. Unsigned stem angles stored negative and marked unverified. Synapse Carbon (2021) widened to `Synapse Carbon (2019–2021)` and Synapse Alloy (2020–2021) to `Synapse Alloy (2019–2021)` (2019/MY20 geometry tables match). Not added: SuperSix EVO 2019 (Gen 2, no catalogue chart), Topstone Carbon 2020–2023 (geometry differs from the 2024 chart), CAAD13 and the Gen 3 SuperSix EVO sold in CY23–CY24 and Synapse Carbon 2023–2024 (no geometry to confirm the catalogue chart) |
| Giant 2027 range: TCR Advanced Pro 0-AXS / Dura-Ace, TCR Advanced SL 0 RED / Dura-Ace, Propel Advanced Pro 0-AXS / Pro-DA / 1 / 2, Defy Advanced Pro 0-AXS / 2 / 4 (11 bikes) | XS–XL | stem, bar width (hoods; drops in the note), crank | Stem angle, spacers, seatpost offset (reversible clamp). The 2027 Propel has a new chart, added as `Propel Advanced (2027)` from Giant's page |
| Canyon current range: Ultimate CF 7 / CF 7 Di2 / CF SLX 8 Di2 / CFR Di2 / CFR AXS, Aeroad CF SLX 7 AXS / 7 Di2 / 8 AXS / 8 Di2 / CFR AXS / CFR Di2 (two listings), Endurace CF 6 / 7 / 7 Di2 / 7 AXS (16 bikes) | 2XS–2XL | crank on all; stem and bar width where the bike has a separate stem and bar | Page has no model year. One-piece cockpits (Aeroad, Ultimate CF SLX and CFR) have no per-size stem or bar width. Endurace CF SLX and Endurace AllRoad not added: their charts are not in the catalogue yet |
| Scott current range: Foil RC Ultimate / Team Replica / Pro / Team / 10 / 20, Addict RC Ultimate / Pro / Team / 10 / 20 / 25 (12 bikes) | XXS–XXL (47–61) | stem, bar width; crank on Addict RC | Page has no model year; Foil RC pages list no crank length, Foil RC Pro no bar width; stem angle, spacers, saddle width |
| Cervélo 2027 range: R5 (5 bikes), S5 (5), Caledonia-5 (5), Soloist (5) — 20 bikes | 48–61 | stem length, bar width, crank, seatpost offset (from Cervélo's spec list) | One-piece HB18/HB19 cockpits; bar width is given in cm with no measuring point; stem angle, bar reach/drop and spacers not listed. Caledonia (non-5), Rouvida, P-Series and P5 not added (charts not in the catalogue) |
| Orbea Orca, current range: M11e / M21e / M20i / M30i / M22 LTD PWR, M22 / M21e / M20i TEAM, M35i, M30i, M30 (11 bikes) | 47–60 | stem, bar width (or one-piece bar size), crank: the defaults Orbea's configurator picks per size | M30/M30i labelled 2026/2027 by Orbea; others show no year (marked unverified). M10i LTD PWR page did not load its size data. Orca Aero (no geometry on the page) and Avant 2027 (reach differs from the 2021 chart) not added; bar reach/drop, spacers |
| Bianchi current range (Italian pages): Oltre RC Dura-Ace Di2, Oltre Comp 105 Di2 / Rival AXS, Specialissima 105 Di2 / Rival / Ultegra Di2, Specialissima PRO Ultegra / Force, Specialissima RC Dura-Ace / Red, Specialissima RC Tour de France, Oltre Race 105 / 105 Di2 (13 bikes) | 44–61 (Oltre 50–59) | one-piece cockpit stem × width, crank, seatpost offset; Oltre Race: separate stem length and angle, bar width, crank | No model year on the bike (NEW range stored as 2027, unverified). Oltre size 47 is not in the catalogue's Oltre chart. Oltre Race geometry replaced with Bianchi's own chart (the earlier rows differed); Oltre Race size 44 has no bar width listed and its seatpost clamp is reversible, so no offset. Oltre PRO Team Replica and Infinito page had no spec text; spacers, stem angle |
| Colnago current range: V4 Ultegra Di2 / 105 Di2 / Rival AXS, C72 La Scala (Super Record WRL), Steelnovo Campagnolo / Shimano + ENVE (6 bikes) | 420–570 | V4: stem, bar width, crank from the spec list. C72 and Steelnovo: crank from the spec list; stem and bar width from the "Default components" line of Colnago's geometry table (marked unverified) | No model year on the pages (stored as 2026, unverified). Seatpost "0.15 offset" read as 15 mm (unverified). C64 / C68 and the customizer bikes (Y1Rs, V5Rs) have no complete-bike spec |
| Wilier, current range (2027) and archive years 2026 / 2025 / 2024: Filante SLR ID2, Filante SL ID2, Verticale SLR, Filante SLR, Filante SL, Granturismo SL, Garda, 0 SL, GTR Team, Cento10 SL (139 versions) | XS–XXL | groupset, chainrings, cassette, wheels, tyres, saddle, seatpost setback, cockpit model | Wilier's spec tables give no stem length, bar width or crank length per size, so those stay empty for the rider. Granturismo SLR and 0 SLR not added (their charts match other catalogue models, not their own). Rapida and Superleggera not added (charts not in the catalogue). Verticale SLR reach corrected to Wilier's table (XS 374, M 387) |
| Cube current range (Dutch pages): Litening AERO C:68X SLT / SLX / Orbit / Race / Pro, Litening AIR C:68X SLT / SLX / Race / Pro, Agree C:62 SLT AXS / SLT Di2 / SLX / Race / Pro / EX / ONE, Attain C:62 SLT / SLX / Race, Attain SLX / Race / Pro (22 bikes; colour and teamline variants with the same parts counted once) | 50–60 (Agree and Attain 47/50–62) | groupset, chainrings, cassette, wheels, tyres, saddle, seatpost, cockpit model | No model year on the pages (stored as 2026, unverified). Cube's spec list gives no stem length, bar width or crank length per size. Litening AERO size 62 and Agree size 47 are on Cube's pages but not in the catalogue charts. Agree C:62 53 cm stack (544) and Attain C:62 62 cm stack (648) corrected to Cube's table |
| Lapierre current range (lapierre-bikes.com): Xelius DRS 9 bikes (incl. Team Replica), Pulsium 7 bikes (16 total) | XS–XL (Pulsium also lists XS and XXL, not in the catalogue chart) | groupset, chainrings, cassette, crank model, wheels, tyres, saddle and width, seatpost and offset, cockpit model with bar reach/drop/flare | No model year on the pages (stored as 2026, unverified). No stem length, bar width or crank length per size. Lapierre's own geometry table for the Xelius DRS 8.0 AXS lists sizes out of order, so the catalogue chart is kept |
| Ridley Noah Fast 3.0 (ridley-bikes.com, per-size pages): Force AXS, Red AXS, Ultegra Di2, Dura-Ace Di2 (4 bikes) | XXS–L (Ultegra Di2 XXS not offered; Dura-Ace XL not in the catalogue chart) | per size: stem length (cockpit 'stem reach'), bar width, reach and drop, crank length, chainrings, cassette, saddle, seatpost offset, wheels | No model year on the pages (stored as 2026, unverified). Ridley's geometry table matches the catalogue chart. Tyre width not given. Other Ridley road models in the catalogue (Falcn 2023, Helium, Fenix) are older generations no longer on the site |

Not added: Factor (bar/stem, crank and seatpost are chosen when ordering, so there is no stock part per size), Pinarello (its pages name the cockpit but list no per-size stem, bar or crank), and, for most brands, model years before the current range.

