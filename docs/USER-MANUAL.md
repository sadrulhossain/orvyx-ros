# User manual

Step by step, one operation at a time. Screens and buttons appear according to your role: if you cannot see a screen, ask an administrator for the permission named in brackets, for example `[orders.create]`. Setup of the first installation is in USER-GUIDE.md.

## 1. Rules that apply everywhere
- **Forms are pages.** New and Edit open on a page of their own (for example Users, New user); Save or Cancel returns to the list.
- **Documents move forward only.** Each document has a status (draft, submitted, approved ...). You cannot edit a document once it has left draft; cancel it or reverse it and make a new one.
- **Approvals.** A person who asks cannot approve their own request on a shared store computer. The approver sees the document, then approves or rejects it.
- **Every entry is for an order or for General stock.** Requisitions, purchase orders, free-issue check-ins, issue requests, store receipts and opening stock rows must say which; a blank is refused.
- **Stock is a ledger.** Stock is never typed in as a number. It changes only through check-in, issue, return, transfer, adjustment, count, finished goods, scrap and opening stock. Wrong entries are corrected by a new, opposite entry.
- **Quantities and units.** Fabric is bought, stored and issued in yards (`yd`); trims in pieces (`pcs`). Quantities keep their decimals exactly.
- **Money.** Amounts are in the document currency with its exchange rate. Totals worked out from unit prices round to 0.01.
- **Dates** are Dhaka dates.
- **Attachments.** Photos and PDFs (challan, invoice, proof of payment) can be added to check-ins, lots and payments.
- **Audit log** records who changed what; nobody can edit it.

## 2. Setting up master data
Menu: Master data. Each list works the same way: **Add**, fill the form, **Save**; click a row to edit; **Delete** only works on a record that is not used anywhere.

| Record | Use |
|--------|-----|
| Units and unit conversions | `yd`, `m`, `pcs`, `doz` (12), `grs` (144), `kg`, `g`. A conversion lets one unit be shown or bought in another (1 yd = 0.9144 m). |
| Material categories | Group materials into a division: fabric, trims, packing, finished goods. |
| Materials | Code, name, category, unit, reorder level (a warning appears when stock falls below it). |
| Colours, sizes, certifications | Used on orders and lots. |
| Suppliers and buyers | Contacts, payment terms, currency. |
| Supplier materials | Which supplier sells which material and at what price. |
| Store locations | Racks, bins and bays, each belonging to a division. |
| Payment methods | Cash, bank and so on. |

Materials, suppliers and buyers can be loaded from a CSV file: open the list, choose **Import**, pick the file, check the preview, confirm.

## 3. Styles and orders
**Create a style** `[styles.create]`
1. Styles, **Add**: code, name, buyer.
2. Open the style and add the bill of materials (BOM): each material with consumption per piece (fabric in yards per piece) and wastage percent.

**Create an order** `[orders.create]`
1. Orders, **Add**: number, buyer, style, order date, delivery date.
2. On the order page, copy the BOM from the style (you can then change it for this order only).
3. Enter the breakdown: colour, size and quantity for every row.
4. Move the order to **Confirmed**.

**Plan the order** `[order_plans.update]`
1. Open the order plan, set *material needed by* and *cutting start* dates, and split into batches if goods are made in parts.
2. Save. The plan shows the material required (consumption + wastage x quantity), what is in stock, what is reserved and what is short. The order becomes **Planned**.

**Reserve stock for an order** `[reservations.create]`: on the order, choose a lot and reserve the quantity; release it if the plan changes.

**Close an order** `[orders.close]`: when everything is delivered, move it to Closed. Cancelled and closed orders cannot be reopened.

Order status flow: draft, confirmed, planned, in production, packed, delivered, closed (cancelled is possible until closing). Cutting, packing and dispatch set the middle statuses themselves.

## 4. Buying
**Requisition (ask to buy)**
1. Requisitions, **Add**; add material lines with quantity and the order they are for.
2. **Submit.** An approver opens it and **Approves** or **Rejects** (with a reason).
3. An approved requisition is turned into a purchase order.

**Purchase order** `[purchase_orders.create]`
1. Purchase orders, **Add**: supplier, order, date, ownership (own or buyer-supplied), currency.
2. Add lines: material, quantity (yards for fabric), unit price.
3. **Submit** for approval. The approver **Approves** (or sends it back to draft).
4. The order becomes *partly received* then *received* as goods are checked in; **Close** it when nothing more will come.

## 5. Receiving goods
1. Deliveries, **Check in** `[deliveries.create]`: choose the purchase order.
2. Enter challan number, invoice number, date and amount; for each line the quantity actually received, the location, and the shade lot for fabric.
3. Attach photos of the challan or invoice.
4. Save. The check-in is **pending**. Goods enter stock only when the store manager **Approves** it `[deliveries.approve]`; a rejected check-in changes nothing.
5. Approval creates the lots and, from the invoice details, the supplier invoice.

## 6. Lots: inspect, move, return
Menu: Lots. A lot is one received quantity of one material at one location.
- **Inspect** `[lots.inspect]`: record pass, hold or fail with a note.
- **Move** `[stock.transfer]`: open the lot, choose the new location and quantity. The ledger shows an out entry and an in entry.
- **Return to supplier** `[lots.return]`: enter the quantity and reason; stock reduces.
- **Labels**: print QR-code labels from the Lots list (all rows on screen) or from one lot.

## 7. Issuing from the store
1. Issue requests, **Add** `[issue_requests.create]`: destination (section, office or outside), the order, and the materials and quantities wanted.
2. **Submit.** The store manager **Approves** or **Rejects**.
3. Storekeeper opens the approved request and **Issues**: picks the lot and location for every line (the screen lists what is available) and enters the quantity actually given.
4. Print the **delivery note** from the issue.
5. **Take leftovers back** `[issues.return]`: open the issue, choose **Return**, enter the quantity coming back; it re-enters stock.

## 8. Finished goods and scrap
Menu: Finished goods and scrap. **Receive** `[store_receipts.create]`: material, location, order or General stock, quantity, date and source (for example Finishing). Scrap is received the same way into a scrap material.

## 9. Keeping stock correct
- **Adjustment** `[adjustments.create]`: choose the lot, enter the damaged or missing quantity and the reason. A general manager approves or rejects.
- **Stock count** `[stock_counts.create]`: choose an order or General stock, make a count sheet of its stock for a location or division, enter what was counted, submit. The variances go to an approver `[stock_counts.approve]`; approval posts the differences to the ledger.
- **Availability and ledger**: Stock, the ledger and availability first ask for an order or General stock, then show only that stock: its balances, locations and movements (an order's ledger also lists what was issued to it from other stock). The reorder warning is about all the stock of a material. The stock reports and their CSV exports work the same way.
- **Opening stock** `[stock.import]`: Stock, **Import**, with the columns listed in USER-GUIDE.md. A material that already has history is refused.

## 10. Money
**Supplier invoices** appear from check-ins; record extra invoices by hand `[invoices.create]`.

**Payments** `[payments.create]`
1. Payments, **New**: direction (supplier payment or buyer receipt), party, method, date, transaction number, amount, currency and exchange rate.
2. Allocate the amount to one or more open invoices; any rest stays as an advance.
3. Attach proof. **Submit**; a general manager **Approves** or **Rejects**.
4. A wrong entry is **reversed**, never edited.

**Buyer invoices** `[buyer_invoices.create]`: record the invoice for a delivery; receipts are allocated to it in the same currency.

**See what is owed**: Ageing shows unpaid invoices by age; Statements shows one supplier or buyer's invoices and payments, printable.

## 11. Cutting, floor and quality
These screens need the production licence.
- **Quotations**: price a style before the order; print the quotation.
- **Process templates, operations, lines, machines**: set up how a garment type is sewn and which lines exist. Process templates opens with a list of garment types; **Template** opens that type's stages, **Back to the list** returns.
- **Line loading**: put an order on a line with a daily target; take it off when finished.
- **Line setup**: assign machines and operators to the operations of an order on a line.
- **Floor layout**: in an order's line setup, **Floor layout** shows which machine stands at which numbered position of that line, for this order only. It starts as a copy of the line's machines that are free on the dates. Change the positions or machines and **Save layout**; **Copy the line's machines again** starts over. The line itself does not change, and a machine cannot be in two layouts on the same days.
- **Shortages**: lists material still missing against each order's plan.
- **Cutting**: plan lays for an order, **Cut** them, record the pieces; bundle tickets print from the order. A damaged panel is replaced from the lay.
- **Floor**: record stage counts (cut, sewn, finished) per line and hour; remove a wrong count. Hourly shows output against target; Live and the wall board show the same on a big screen.
- **Quality**: record defects with a defect code and the rework result.
- **Outsourced**: add a job, **Send** pieces out, **Receive** them back.
- **Stations**: counts and quality checks after sewing, recorded by the person assigned to each station.
- **Inspections**: open a final inspection for an order, record its result.
- **Operators and line staff**: add operators, reset a PIN, choose who works on which line.

## 12. Packing and dispatch
1. **Packing**: open the order; pack cartons with size and colour quantities.
2. Make a **packing list** and close packing; print it.
3. **Reconciliation** on the same page compares ordered, cut, packed and dispatched pieces and shows what is still to dispatch. Download it as CSV. The packing list screen shows the same figures per order with a reconciled flag.
4. **Dispatch** `[dispatches.create]`: send the cartons, print the delivery note. Record a **buyer return** `[dispatches.update]` if goods come back.

## 13. Reports and alerts
- Reports: each report has its own menu entry under Reports and its own permission: stock movement (`reports.stock_movement`), stock age (`reports.stock_age`), stock valuation (`reports.valuation`), and, with the production licence, production, quality, fabric, stations and rework (`floor_reports.<name>`). Give a role only the reports it needs.
- Choose what to report on first: an order for the production reports, an order or General stock for the stock reports. The CSV export holds the same rows.
- The planner list is separate; every report can be exported to CSV.
- Alerts (low stock, overdue invoices) appear under the bell for users who hold the alert permission.

## 14. Administration
- **Users and roles**: one account per person, with name, email, phone, employee code, designation and department (picked from lists kept in the Designations and Departments menus under Access), address and a photo (JPEG, PNG or WebP). Anyone allowed to edit users can change all of these for any user; only a superadmin can edit a superadmin account. A role is a set of permissions; a user can give others only permissions they hold. The superadmin cannot be deleted or suspended. The Permissions menu (Access) lists every permission, what it allows and which roles hold it; anyone with `permissions.update` picks a role there, ticks what it may do and saves (only permissions they hold themselves).
- **Menus**: rename, reorder or hide menu entries; they cannot be created or deleted.
- **Settings**: factory name, address, logo and other options. Secrets are write-only.
- **Backups** `[backups.manage]`: make, list and verify backups. Restoring is in RESTORE.md.
- **Shared store computers**: see USER-GUIDE.md.
- **Profile**: change all your own details and photo, your password (needs the current one) and your store PIN. Changing your email also needs the current password.

## 15. Common questions
- *I entered something wrong.* Draft documents can be edited or deleted. Approved ones are reversed or adjusted, never edited.
- *Stock does not show after a check-in.* It is waiting for approval.
- *A button is missing.* Your role lacks the permission; ask an administrator.
- *The unit looks wrong.* Fabric is in yards; a unit conversion shows it in metres where needed.
