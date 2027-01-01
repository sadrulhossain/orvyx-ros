# User guide

How the store and purchasing office use the application. Every operation step by step: USER-MANUAL.md. A sample order with the value for every field: SAMPLE-ORDER.md. Screens appear in the menu according to a user's role.

## Setting up
1. Settings: factory name, address and logo (printed on delivery notes and statements).
2. Users and roles: one account per person.
3. Master data: units, categories, materials (set a reorder level to be warned), suppliers, buyers. Materials, suppliers and buyers can be loaded from CSV.
4. Store locations.
5. Opening stock: Stock, then Import. Columns: material, location, quantity, unit_price (taka), date (YYYY-MM-DD), ownership, order, shade_lot, certification, certificate_number. Every row needs an order number, or GENERAL for general stock; a blank is refused. A material that already has stock history is refused, so a file cannot be loaded twice.

## Everyday work
| Job | Where | Who approves |
|-----|-------|--------------|
| Plan an order | Orders: breakdown, bill of materials, order plan | - |
| Ask to buy | Requisitions | Merchandiser, purchase officer or store manager |
| Buy | Purchase orders | General manager |
| Receive goods | Check-in; goods enter stock on approval | Store manager |
| Inspect, move, return to supplier | Lots | - |
| Issue to a section, office or outside | Issue requests, then issue; print the delivery note from the issue | Store manager |
| Take leftovers back | Issues | - |
| Receive finished goods and scrap | Finished goods and scrap | - |
| Correct a count or write off damage | Lots, then Adjustments | General manager |
| Pay or receive money | Payments; wrong entries are reversed, not edited | General manager |
| See what is owed | Ageing and statements | - |
| Stock movement, age and value | Reports | - |

Lot labels with QR codes are printed from Lots (all rows on screen) or from one lot.

## Samples, buyer approvals and letters of credit

Merchandising > **Samples and LC** (also a button on each order) needs both the inventory and the production licence. Per good on the order: supplier offers, material samples per colour, and the buyer's decision per colour, every round kept. Approving names the received sample the buyer chose; on a colour already approved, use **Mark approved sample**. A purchase order for a good is refused until its colours are approved; a line without a colour needs all of them. Orders created before this screen existed are not held. Size samples start after goods are received, and fabric issued to them leaves stock as "Sample use". The bulk production approval is the order's buyer approval: cutting stays blocked without it. Letters of credit not shipped are listed and alerted `lc_alert_days` (Settings, default 7) before the shipment deadline.

On an existing installation run once, after the update: `php artisan db:seed --class=SamplingModuleSeeder` (adds the menu entry and permissions).

## Shared store computers
1. Create a user for the computer, give it the storekeeper role and tick "Shared store computer".
2. Each staff member sets a PIN under their profile (or an administrator sets it on the user).
3. The computer signs in once. Before saving anything, a person chooses their name and enters the PIN. Entries are recorded in their name for 5 minutes or until they press Done.

Five wrong PINs lock it for 15 minutes; a new PIN set by an administrator unlocks it at once. A shared computer can never approve anything.

## Demonstration data
On a demonstration installation only (it refuses to run in production or where buyers exist):
```sh
docker compose exec -T php php artisan db:seed --class=DemoSeeder
```

To try the setup screens without the sample orders, add only demo master data (buyers, suppliers, colours, sizes, materials, buildings, floors, sections, lines, machines, operations, operators with PIN 1234). It is safe to repeat and refused in production. `DemoSeeder` above then refuses to run, because there are buyers already.

```sh
docker compose exec -T php php artisan db:seed --class=DemoMasterDataSeeder
```

