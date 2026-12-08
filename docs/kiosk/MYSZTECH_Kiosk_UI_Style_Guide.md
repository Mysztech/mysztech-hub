# MYSZTECH Kiosk UI Style Guide

**Document version:** 0.4 · **Status:** Flutter implementation guide · **Date:** 3 December 2026

Shared tokens for Food, Retail, and retained Services visuals. Current source is `kiosk/lib/ui/core/universal_brand.dart`, with screen-specific values in `kiosk_welcome.dart`, `kiosk_entry.dart`, and `kiosk_receipt.dart`. Services is Coming soon. See the [documentation index](DOCUMENTATION_INDEX.md). Measurements below are Flutter logical pixels, not physical screen pixels or browser CSS.

## 1. Color palette

Use the same orange accent and neutral surfaces across customer screens and Admin Setup.

### Brand & interaction

| Token | HEX | Usage |
| --- | --- | --- |
| Primary orange | `#BC3D16` | Primary buttons |
| Primary hover | `#A5300F` | Pointer hover |
| Accent text | `#9F2F0F` | Selected and pending text |
| Accent surface | `#FFF0E9` | Selected backgrounds |
| Focus ring | `#B24018` | Keyboard focus outline |

### Surfaces & text

| Token | HEX | Usage |
| --- | --- | --- |
| Background | `#FAF8F5` | Page canvas |
| Surface | `#FFFFFF` | Cards and header |
| Primary text | `#24201E` | Headings and labels |
| Muted text | `#625C56` | Supporting copy |
| Border | `#E7E1DA` | Dividers and outlines |

### Feedback & selection

| Token | HEX | Usage |
| --- | --- | --- |
| Success text | `#176344` | Completion icon |
| Success surface | `#E8F5ED` | Completion icon background |
| Validation | `#A12710` | Validation messages |
| Selected border | `#D17756` | Selected options |

## 2. Typography

Inter is bundled as `kiosk/assets/fonts/Inter-Variable.ttf` for offline use.
Use tabular figures for prices, totals, and order references.

| Role | Current size | Weight | Use |
|---|---|---|---|
| Customer Welcome heading | 27–36 | 700 | Screen-specific image/caption layout |
| Customer Welcome supporting copy | 16–19 | Normal | Maximum readable width 560 |
| General screen heading | 32–48 | Variable 740 | Shared SectionHeading |
| Detail heading | 24.8–36 narrow; 32–42 wide | Shared heading style | Width-dependent |
| Section heading | 19.6 | Variable 740 | Line height 1.25 |
| Body / input | 16 | 400 body / variable 480 input | Shared text/input |
| Field label / standard action | 15.2 | Variable 690 / 710 | Action line height 1.2 |
| Kiosk action | 18 | Shared action weight | Large customer actions |
| Product name / price | 17 / 16 | Bold / variable 780 | Tabular price figures |
| Metadata | 12–14 | Component-specific | Supporting copy, footer |
| Receipt preview body | 13 | Monospace | Line height 1.45; receipt business heading is Inter 18 |

There is no physical printed-receipt implementation. The saved 58/80 mm paper
preference selects the corresponding preview width.

## 3. Buttons and UI states

| Component / state | Fill | Text / icon | Border / behavior |
| --- | --- | --- | --- |
| Primary · default | #BC3D16 | #FFFFFF | #BC3D16 |
| Primary · hover | #A5300F | #FFFFFF | #A5300F |
| Secondary · default | #FFFFFF | #24201E | #E7E1DA |
| Secondary · hover | #FDF9F5 | #24201E | #CFC0B2 |
| Icon button · hover | #FFF0E9 | #9F2F0F | #E3A38B |
| Category · selected | #FFF0E9 | #9F2F0F | Transparent |
| Option · selected | #FFF0E9 | #9F2F0F | #D17756 |
| Admin mode · selected | #FFF8F4 | #24201E | #DD9E87 |
| Selected payment card | #FFF9F5 | #24201E | #D17756 · 2 px selected border |
| Keyboard focus | Existing fill | Existing text | #B24018 · 3 px ring / 3 px offset |
| Disabled | Existing fill | Existing text | 44% opacity for the whole button |

- **Primary action**. Use the orange button for actions such as **View order** and **Review & checkout**. **Back** uses the white secondary button.
- **Standard button**. Minimum height 49 px, radius 11 px, padding 10 px vertical and 17 px horizontal, and 10 px between icon and label.
- **Hero button**. Minimum height 54 px and 19 px horizontal padding.
- **Kiosk actions**. Shared kiosk actions have a 60 px minimum; Welcome wraps its primary action to at least 64 px. Icon buttons use a 48 × 48 minimum and Material padded tap targets.
- **Pressed state**. Flutter Material supplies interaction feedback; shared custom tokens define hover, focus, selected, and disabled states.
- **Feedback**. **Payment pending** uses `#9F2F0F` on `#FFF0E9`. The completion icon uses `#176344` on `#E8F5ED`. Validation messages use `#A12710`.

## 4. Layout and components

| Component | Current values | Usage |
|---|---|---|
| Customer header | 72 high; 65 narrow | Logo image/wordmark and context/actions |
| Shared frame | Max 1280; sidebar gap 24 | Food customer sidebar 118; setup sidebar 236 |
| Food catalogue | Preferred 4 columns above 1160, 3 above 900, 2 otherwise | Actual count may reduce to 1 based on workspace/text size; grid gap 14 |
| Panel | Radius 18; responsive padding 17 or 20–39 | Details, review, checkout, and setup |
| Inputs | Shared minimum height 46; radius 9 | Border #D9D0C8; focus border 3 |
| Progress | Browse → Review → Payment → Complete | Retail first step is Scan items |
| Receipt dialog | Max width 460; max height 90% viewport | Scrollable content; 58 mm preview max 300, 80 mm max 420; Close receipt |
| Narrow layout | At 630 and below; shared inset 13 | Food categories become horizontal; Retail retains scan/basket layout |
| Shared dialog barrier | #261D18 at approximately 48% | Dialog placement defaults to bottom center |
| Device Home | Expanding artwork, lower actions; wide side-by-side | Responsive page rather than fixed artboard |
| Welcome | Mode photo and rounded lower caption/action panel | Logo tap/hold gestures; mode badge |

Portrait banners and forms use `KioskReachStage`; small windows, enlarged text,
and keyboard insets reclaim decorative space. Retail has a dedicated responsive
scanner/basket workspace and no customer category rail or search.

### Industry icon colors

| Mode | Fill | Icon |
| --- | --- | --- |
| F&B | `#FFEDE3` | `#AA3B19` |
| Retail | `#F3EEE6` | `#725435` |
| Services | `#EAF1EC` | `#315E4B` |
