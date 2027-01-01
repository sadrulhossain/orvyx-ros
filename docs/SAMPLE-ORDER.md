# One order, field by field

Every step of a complete order, with what to type in each field. The same values are already saved on a demonstration installation, so you can open a record and compare.

## Load it
Put a password of your choice in `api/.env` as `DEMO_USER_PASSWORD`, then:
```sh
docker compose exec -T php php artisan db:seed --class=SampleOrderSeeder
```
It adds the demo master data, one user per role and order `SAMPLE-1001`, and does nothing to the order the second time. It is refused in production. `--class=RoleUsersSeeder` adds only the users.

**To type an order yourself**, follow the steps with other numbers: style `SAMPLE-SHIRT-2`, quotation `SAMPLE-Q2`, order `SAMPLE-1002`, invoice `INV-SAMPLE-2`.

## Who signs in
All use `DEMO_USER_PASSWORD`. Your superadmin account can do every step too.

| Role | Email (`@orvyx-ros.localhost`) | Steps |
|------|--------------------------------|-------|
| Merchandiser | `merchandiser` | 1-3, 16 |
| Planner | `planner` | 3, 10 |
| Purchase officer | `purchase.officer` | 4, 5 |
| General manager | `general.manager` | approves 4, 5, 15 |
| Store manager | `store.manager` | approves 6, 8 |
| Storekeeper | `storekeeper` | 6-8 |
| Cutting in-charge | `cutting.incharge` | 9 |
| Line supervisor | `line.supervisor` | 11 |
| Quality inspector | `quality.inspector` | 11, 13 |
| Finishing and packing in-charge | `finishing.packing.incharge` | 11, 12, 14 |
| Accounts officer | `accounts.officer` | 15 |
| Administrator, viewer | `administrator`, `viewer` | none (setup, read only) |

Dates below are counted from the day you work: "today - 30" is a month ago. Money is typed in taka.

## 0. Once, before the first order
**Master data, Locations, Add** (store manager)
| Code | Name | Store division |
|------|------|----------------|
| `SAMPLE-FAB` | Fabric rack 1 | Fabric |
| `SAMPLE-TRM` | Trims bin 1 | Trims and accessories |

Buyers, suppliers, materials, colours, sizes and lines come from the demo master data.

## 1. Style (merchandiser)
**Styles, Add**
| Field | Type | Meaning |
|-------|------|---------|
| Style code | `SAMPLE-SHIRT` | your short name for the design |
| Name | Men's woven shirt | |
| Buyer | Northwind Apparel (demo) | who orders it |
| Garment type | Woven shirt | decides the production stages |

The rest is optional. Fabric quality is how the fabric is made ("poplin, 40s x 40s yarn, 120 GSM"); the three label fields are short words on which label goes where ("Woven brand label, back neck"), not quantities (those are in the bill of materials). Preferred supplier is picked from your suppliers.

**Bill of materials** = what one shirt uses:
| Material | Consumption (per piece) | Wastage % |
|----------|-------------------------|-----------|
| FAB-004 poplin (yd) | 1.75 | 3 |
| BTN-001 button (grs = 144) | 0.0556 (8 buttons) | 2 |
| LBL-001 main label (pcs) | 1 | 2 |

Leave colour and size empty (same for all). **Save materials**.

## 2. Quotation, then the order (merchandiser)
**Quotations, Add**
| Field | Type | Meaning |
|-------|------|---------|
| Quotation number | `SAMPLE-Q1` | |
| Style | SAMPLE-SHIRT | |
| Order quantity | 120 | shirts the buyer wants |
| Production days | 5 | days to make them |
| Currency | BDT | |

Open it and fill the cost sheet. **All amounts are for one batch of 12 shirts**, not for the whole order.
| Goods item | Unit | Quantity (for 12) | Price |
|------------|------|-------------------|-------|
| Cotton poplin | yd | 21.63 (1.75 x 12 + 3%) | 220 |
| Shirt button | grs | 0.6806 | 180 |
| Main label | pcs | 12.24 | 2 |

| Field | Type |
|-------|------|
| Lump sum: Carton and poly | 120 |
| Salary and wages | 900 |
| Utility | 120 |
| Commercial | 80 |
| Transport and vehicle | 100 |
| Profit (percent) | 10 |
| Colour, quantity | Navy, 120 |
| Size ratio S, M, L, XL | 2, 4, 4, 2 (must add up to 12) |

**Save cost sheet**: the quoted price is 570.70 a shirt. To quote a different price, type it in **Final unit price** and save: the profit becomes what that price leaves over the costs. Then **Confirm as order**:
| Field | Type |
|-------|------|
| Order number | `SAMPLE-1001` |
| Buyer's purchase order | `NW-PO-5521` |
| Order date | today - 30 |
| Delivery date | today + 10 |

The order gets the colour/size breakdown (S 20, M 40, L 40, XL 20) and the bill of materials.

## 3. Buyer approval and plan
Order page, **Buyer approval** (merchandiser). Cutting is refused without it.
| Approved on | Reference | Approved by, on the buyer's side |
|---|---|---|
| today - 28 | Email of the fit sample approval | Emma Clarke |

Order page, **Order plan** (planner)
| Materials needed by | Cutting starts | Sewing starts | Finishing starts |
|---|---|---|---|
| today - 15 | today - 8 | today - 6 | today - 3 |

In the order's stages, switch off: thread cutting, check after thread cutting, check after button attach, wash and dry, label attach, check after label attach, check after ironing.

### Samples before buying (Samples and LC, on the order)
A good can be bought only in colours the buyer has approved. For each good:
| Step | Who | What to type |
|------|-----|--------------|
| Add offer | purchase officer | Supplier, price per stock unit (220 for fabric), currency BDT, lead time 7 days |
| Request sample (optional) | merchandiser | Quantity 5, unit yd, requested date; press **Received** when it arrives |
| Send to buyer | merchandiser | Sent date and courier reference `SMPL-1` |
| Buyer's decision | merchandiser | Approved (and which received sample, if any), or Returned with the buyer's comments (then send again) |

After the goods are checked in (step 6): **Request size sample** (merchandiser: size S, 1 piece), **Start making** (line supervisor), **Issue fabric** (storekeeper: 1 yd), **Mark ready**, **Send to buyer** and **Buyer's answer** (merchandiser). A returned sample needs a new request, which is the next round. Letters of credit are for goods from abroad, so this local order has none.

## 4. Requisition: ask to buy (purchase officer)
**Requisitions, Add**: order `SAMPLE-1001`, tick **Start with the order's required materials**, Needed by today - 15. Save, **Submit for approval**. General manager: **Approve**.

## 5. Purchase orders (purchase officer)
On the approved requisition, **Make purchase order**, once for each supplier. Keep only that supplier's lines.
| Field | First order | Second order |
|-------|-------------|--------------|
| Supplier | SUP-02 Eastern Woven Mills | SUP-04 Prime Trims |
| Order date / Expected delivery | today - 22 / today - 15 | same |
| Ownership | Own | Own |
| Currency | BDT | BDT |
| Payment terms (days) | 30 | 30 |
| Lines: material, quantity, price per unit | FAB-004, 220, 220 | BTN-001, 7, 180 and LBL-001, 125, 2 |

**Save lines**, **Submit for approval**. General manager: **Approve**.

## 6. Check-in: goods arrive (storekeeper)
**Check-in, Add**, choose the purchase order.
| Field | Fabric | Trims |
|-------|--------|-------|
| Received on | today - 16 | today - 16 |
| Challan number (supplier's delivery slip) | CH-778 | CH-316 |
| Invoice number | EWM-1042 | PTA-207 |
| Invoice date | today - 16 | today - 16 |
| Invoice amount | 48400 | 1510 |
| Location | SAMPLE-FAB | SAMPLE-TRM |
| Good quantity | 220 | 7 and 125 |
| Shade lot (dye batch) | A1 | empty |

**Save check-in**. Store manager: **Approve**. Only now is the stock there.

## 7. Inspect the lots (storekeeper)
**Lots**, open each of the three, record an inspection: date today - 15, result **Passed**.

## 8. Issue to cutting
**Issue requests, Add** (storekeeper)
| Field | Type |
|-------|------|
| Order | SAMPLE-1001 |
| Issue to | Section |
| Section, office or receiver | Cutting |
| Needed by | today - 8 |
| Lines | FAB-004 218, BTN-001 7, LBL-001 125 |

**Submit for approval**. Store manager: **Approve**. Storekeeper, **Issue from stock**: type the same quantities against each lot, **Issue goods**. 1 yd of fabric stays in the store (1 yd went to the size sample).

## 9. Cutting (cutting in-charge)
**Cutting**, open the order, **New lay** (a lay is a stack of fabric layers cut together).
| Field | Type | Meaning |
|-------|------|---------|
| Fabric | FAB-004 | |
| Colour | Navy | |
| Cutting table | CT-1 | |
| Date | today - 7 | |
| Marker length | 21 | yards of one layer |
| Marker efficiency % | 84 | share of the layer that becomes shirt |
| Marker S, M, L, XL | 2, 4, 4, 2 | shirts per layer |
| Roll number / Shade lot | R-1 / A1 | |
| Plies | 10 | layers: 10 x 12 = 120 shirts |
| Fabric used | 212 | taken from the roll |

**Save lay**, then **Cut**. It makes the bundles.

## 10. Lines (planner)
**Line loading**
| Stage | Line | Pieces | Start date | Target per hour |
|-------|------|--------|------------|-----------------|
| Assembly | SL-1 | 120 | today - 5 | 20 |

Target per hour is needed because the sample style has no standard times.

**Line staff** (who may record on which line, needed before step 11): PL-1 line supervisor; SL-1 line supervisor and quality inspector; PK-1 finishing and packing in-charge. **Save** each.

## 11. Floor and quality
**Floor** (line supervisor): choose the line and the order, type **Pieces received** and **Good pieces passed**, **Record**.
| Line | Stage | Date | Received / passed |
|------|-------|------|-------------------|
| PL-1 | Collar, Cuff, Sleeve, Front, Back (one each) | today - 5 | 120 / 120 |
| SL-1 | Assembly | today - 4 | 120 / 120 |

**Stations**, end-of-line quality check (quality inspector)
| Sewing line | Date | Pieces checked | Defective from Assembly |
|---|---|---|---|
| SL-1 | today - 4 | 120 | 3 |

Then on that check, **Outcome**: date today - 3, Reworked 3.

**Stations** (finishing and packing in-charge): choose the station, Pieces in 120, Pieces out 120, **Save the day**. Button attach on today - 3, then Ironing on today - 2.

## 12. Packing (finishing and packing in-charge)
**Packing**, open the order.
| Field | Type |
|-------|------|
| Packing line | PK-1 |
| Date / Hour | today - 1 / 11 |
| Number of cartons | 10 |
| Navy S, M, L, XL (in one carton) | 2, 4, 4, 2 |
| Weight, kg / Size | 4.5 / 60x40x30 cm |

**Pack**, **Mark packed**, **Make packing list** (leave From and To carton empty).

## 13. Final inspection (quality inspector)
**Inspections**
| Order | Date | Lot size | Sample size | Defective allowed | Then: defective pieces found |
|---|---|---|---|---|---|
| SAMPLE-1001 | today - 1 | 120 | 20 | 1 | 0 |

The goods cannot leave while an inspection is pending or failed.

## 14. Dispatch (finishing and packing in-charge)
**Packing**, open the order, on the packing list **Dispatch**: Date today, Destination Chattogram port, Vehicle DHAKA METRO-TA-11-2233, Driver Karim.

## 15. Money (accounts officer)
**Buyer invoices, Add**: buyer Northwind, order SAMPLE-1001, Invoice number `INV-SAMPLE-1`, date today, due today + 30, Amount 68484 (120 x 570.70).

**Payments, New**, three times. Method Bank transfer, Currency BDT, Date today; put the whole amount against the invoice listed below, **Record payment**.
| Direction | Party | Amount | Transaction or cheque number |
|-----------|-------|--------|------------------------------|
| Receipt from buyer | Northwind | 68484 | TT-90871 |
| Payment to supplier | SUP-02 | 48400 | TXN-SUP-02 |
| Payment to supplier | SUP-04 | 1510 | TXN-SUP-04 |

General manager: **Approve** each.

## 16. Close
Purchase officer: open both purchase orders, **Close order**. Merchandiser: on the order, move it to **Closed**.

## Not in this sample
Finished goods into the store (**Finished goods and scrap**), leftovers back (**Issues, Return to store**), reserving stock and outsourced work. See USER-MANUAL.md.
