# Flutter Mobile App - Inventory Transaction Bug Analysis

## Overview

This document describes bugs found in the inventory transaction data sent from the Flutter POS mobile app. Use this to audit the Flutter source code and fix the root causes.

---

## Data Model Context

The system has two places where quantity is stored:

1. **`inventories.current_quantity`** - The TOTAL quantity across ALL outlets (sum)
2. **`inventory_outlet.current_quantity`** - The quantity for a SPECIFIC outlet (pivot table)

Each outlet has its own stock level. When a transaction happens at an outlet, it should only affect that outlet's quantity.

---

## Bugs Identified

### Bug #1: Using Wrong Quantity Source

**Problem:** The app is using `inventories.current_quantity` (total across all outlets) instead of `inventory_outlet.current_quantity` (specific outlet's quantity).

**Evidence:** Transaction showed `qty_before: 148` when the outlet's actual quantity should have been `28`. The value `148` appears to be the sum across all outlets.

**Correct Logic:** When creating a transaction for an outlet, the `qty_before` must come from the `inventory_outlet` pivot table filtered by both `inventory_id` AND `outlet_id`.

---

### Bug #2: Stale/Cached Quantity Values

**Problem:** The app caches the quantity value and reuses it for multiple transactions without updating.

**Evidence:** 
- Transaction #4 set stock to 20
- Transaction #5 correctly used 20 and reduced to 16
- Transaction #6 still used 20 (should have been 16)

**Correct Logic:** Before creating EACH transaction, the app must fetch the current quantity fresh (either from local DB or server). After each transaction, the local cache must be updated with the new `stock_after` value.

---

### Bug #3: Cross-Outlet Quantity Pollution

**Problem:** Transactions for one outlet are using quantity values from a different outlet.

**Evidence:** NAVY BLUE CAFE outlet's first transaction showed `qty_before: 47` when it should have been `0` (no prior transactions for that outlet). The value `47` came from another outlet.

**Correct Logic:** When fetching quantity, the query MUST filter by `outlet_id`. The app must maintain outlet-specific quantity tracking, not a global inventory quantity.

---

### Bug #4: Wrong `stock_after` Calculation

**Problem:** Since `qty_before` is wrong, the calculated `stock_after` is also wrong.

**Correct Logic:** `stock_after = qty_before + difference_quantity`. This only works correctly if `qty_before` is the correct outlet-specific value.

---

### Bug #5: Wrong `difference_quantity` Sign

**Problem:** Stock Out transactions were sending positive `difference_quantity` instead of negative.

**Note:** The server now auto-corrects this, but the app should still send correct values.

**Correct Logic:**
- Stock In: `difference_quantity` = POSITIVE (adding stock)
- Stock Out: `difference_quantity` = NEGATIVE (removing stock)
- Adjustment: `difference_quantity` = `counted_quantity - qty_before` (can be positive or negative)

---

## Correct Business Logic

### For Stock Out (Sale/Order):

1. Get the current quantity from `inventory_outlet` pivot for the specific `inventory_id` + `outlet_id`
2. Calculate: `difference_quantity = -sold_quantity` (negative)
3. Calculate: `stock_after = current_quantity + difference_quantity`
4. Create transaction with these values
5. Update local cache with new `stock_after` for next transaction

### For Stock In (Receiving):

1. Get the current quantity from `inventory_outlet` pivot for the specific `inventory_id` + `outlet_id`
2. Calculate: `difference_quantity = +added_quantity` (positive)
3. Calculate: `stock_after = current_quantity + difference_quantity`
4. Create transaction with these values
5. Update local cache with new `stock_after` for next transaction

### For Stock Adjustment:

1. Get the current quantity from `inventory_outlet` pivot for the specific `inventory_id` + `outlet_id`
2. User enters `counted_quantity` (physical count)
3. Calculate: `difference_quantity = counted_quantity - current_quantity`
4. Set: `stock_after = counted_quantity` (the physical count becomes the new quantity)
5. Create transaction with these values
6. Update local cache with new `stock_after`

### For Processing Multiple Cart Items:

Each item must be processed sequentially with fresh quantity for each:
1. Get fresh quantity for item 1, create transaction, update cache
2. Get fresh quantity for item 2, create transaction, update cache
3. Repeat for all items

Do NOT use the same cached quantity for all items.

---

## Key Questions to Answer When Reviewing Flutter Code

1. **Where does `qty_before` come from?**
   - Must be from `inventory_outlet` pivot table (outlet-specific)
   - Must NOT be from `inventories` table (total across outlets)

2. **Is the quantity fetched fresh before each transaction?**
   - Must fetch before each transaction, not reuse cached value

3. **Is `outlet_id` used when fetching quantity?**
   - Must filter by both `inventory_id` AND `outlet_id`

4. **Is `difference_quantity` signed correctly?**
   - Negative for Stock Out
   - Positive for Stock In

5. **Is `stock_after` calculated from the correct base?**
   - Must use the correct outlet-specific `qty_before`

6. **Is local state updated after each transaction?**
   - Cache must reflect new `stock_after` for next transaction

---

## Server-Side Protection (Already Implemented)

The Laravel backend now has these protections in `InventoryTransactionObserver`:

1. Auto-fixes `difference_quantity` sign for Stock Out/In
2. Recalculates `qty_before` from actual pivot value
3. Recalculates `stock_after` from corrected values
4. Handles Stock Adjustment correctly (`stock_after = counted_quantity`)

**However**, fixing the Flutter app is still important because:
- Reduces server load
- Transaction history shows correct intended values
- Offline mode will work correctly
- Audit trail is accurate

---

## Summary

| Field | Correct Source/Calculation |
|-------|---------------------------|
| `qty_before` | `inventory_outlet.current_quantity` WHERE `inventory_id` AND `outlet_id` |
| `difference_quantity` | Negative for Out, Positive for In |
| `stock_after` | `qty_before + difference_quantity` (or `counted_quantity` for Adjustment) |
| Cache | Must update after EACH transaction |
