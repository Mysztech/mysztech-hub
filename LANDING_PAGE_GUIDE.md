# Landing Page Structure & Guide

## Overview
The landing page is organized into modular, reusable sections for easy maintenance and updates.

## File Structure
```
resources/views/landing/
├── layout.blade.php           # Main layout template
├── index.blade.php            # Landing page content
└── sections/
    ├── header.blade.php       # Navigation & header
    ├── hero.blade.php         # Hero/banner section
    ├── features.blade.php     # Features showcase (9 features)
    ├── how-it-works.blade.php # 4-step process section
    ├── faq.blade.php          # FAQ accordion section
    ├── cta.blade.php          # Call-to-action section
    └── footer.blade.php       # Footer with links & social
```

## Routes
- **`/`** - Main landing page (requires guest middleware)
- **`/landing`** - Alternative landing page route (no middleware)
- **`filament.customer.auth.login`** - Login page
- **`filament.customer.auth.register`** - Registration page
- **`/dashboard`** - Customer dashboard

## Sections Description

### 1. Header (`sections/header.blade.php`)
Navigation bar with:
- Logo
- Navigation links (Features, How It Works, FAQ)
- Authentication links (Sign In, Get Started, Dashboard)
- Sticky positioning for easy access

**Customize:**
- Update logo and brand name
- Add/remove navigation links
- Change color scheme

### 2. Hero (`sections/hero.blade.php`)
Landing hero section with:
- Main headline with gradient text
- Subheading
- CTA buttons (Start Free Trial, Sign In)
- Benefits list
- Dashboard preview mockup

**Customize:**
- Update headline and subheading
- Change button text and links
- Modify dashboard preview statistics

### 3. Features (`sections/features.blade.php`)
Showcases 9 key features:
1. Sales Management
2. Inventory Control
3. Multi-Outlet Support
4. Customer Management
5. Analytics & Reports
6. Role-Based Access
7. Receipt Printing
8. Payment Methods

**Customize:**
- Add/remove features (grid is 3 columns, responsive)
- Update feature descriptions
- Change icons (SVG in code)
- Modify color schemes per feature

### 4. How It Works (`sections/how-it-works.blade.php`)
4-step process with visual flow:
1. Create Account
2. Setup Products
3. Configure Staff
4. Start Selling

**Customize:**
- Update step titles and descriptions
- Change number of steps
- Modify styling of step indicators

### 5. FAQ (`sections/faq.blade.php`)
Expandable FAQ accordion with 6 questions covering:
- Multi-outlet management
- Payment methods
- Receipt customization
- Available reports
- Data security
- Support & training

**Customize:**
- Add/remove FAQ items
- Update questions and answers
- Styling uses CSS `<details>` element (no JavaScript needed)

### 6. CTA (`sections/cta.blade.php`)
Call-to-action banner with:
- Bold headline
- Subheading
- Dual CTA buttons
- Disclaimer text
- Blue gradient background

**Customize:**
- Update headlines and buttons
- Change background gradient
- Modify button text and links

### 7. Footer (`sections/footer.blade.php`)
Footer with:
- Brand info
- Quick links (Product, Company, Legal)
- Social media links
- Copyright info

**Customize:**
- Add/remove footer links
- Update social media URLs
- Modify company information

## Features Highlighted

The landing page highlights these key POS system features based on your models:

1. **Sales Management** - Transaction processing with taxes & discounts
2. **Inventory Control** - Real-time stock tracking, variants, modifiers
3. **Multi-Outlet Support** - Manage multiple locations with central reporting
4. **Customer Management** - Customer profiles, purchase history, loyalty
5. **Analytics & Reports** - Sales by category, revenue tracking, metrics
6. **Role-Based Access** - Staff management with permission controls
7. **Receipt Printing** - Customizable receipts with branding
8. **Payment Methods** - Multiple payment types support
9. (Additional) - Item variants, modifiers, discounts, taxes

## Design System

### Colors
- **Primary**: Blue (`#2563eb`, `#1d4ed8`)
- **Secondary**: Gray (`#6b7280`, `#374151`)
- **Success**: Green (`#10b981`)
- **Neutral**: Light gray for backgrounds

### Typography
- Font: Instrument Sans (fallback: ui-sans-serif)
- Sizes: 5xl (hero), 4xl (sections), xl (body), sm (details)
- Weights: 400 (normal), 500, 600 (semibold), 700 (bold)

### Responsive Design
- Mobile-first approach
- Breakpoints: `sm`, `md`, `lg`
- Grid columns: 1 (mobile) → 2 (tablet) → 3/4 (desktop)

### Dark Mode
- **Full dark mode support** using `dark:` classes
- **Theme toggle button** in header (sun/moon icon)
- **Automatic detection** of system preference on first visit
- **Persistent storage** - theme preference saved in localStorage
- **No flash** - theme initialized before page renders
- **Colors defined** for both light and dark modes

**How it works:**
1. On first visit, detects system dark mode preference
2. User can toggle with button in header
3. Selection is saved to localStorage
4. Theme persists across page visits

## Customization Tips

### 1. Update Colors
Search and replace color classes:
- `from-blue-600` → change primary color
- `dark:bg-gray-800` → change dark mode background

### 2. Add New Section
Create new file: `resources/views/landing/sections/your-section.blade.php`
Include in `landing/index.blade.php`:
```blade
@include('landing.sections.your-section')
```

### 3. Modify Feature List
Edit the 3x3 grid in `features.blade.php`:
- Each feature is a separate `<div>` with class `bg-white dark:bg-gray-800`
- Update icon (SVG), title, and description
- Grid adjusts automatically

### 4. Update Links
Routes use Filament's authentication:
```blade
<!-- Login -->
{{ route('filament.customer.auth.login') }}

<!-- Register -->
{{ route('filament.customer.auth.register') }}

<!-- Dashboard -->
{{ url('/dashboard') }}
```

- Replace `href="#"` with actual URLs
- Use correct route names (see Routes section above)
- All external links use `href="#"`

## Testing

1. **Mobile Responsive**: Test at 320px, 768px, 1024px widths
2. **Dark Mode**: 
   - Toggle with button in header (sun/moon icon)
   - Check localStorage for 'theme' key
   - Reload page to verify persistence
   - Clear localStorage to test system preference detection
3. **Links**: Verify all navigation links work
4. **Authentication States**: Test both authenticated and guest states
5. **Performance**: Check Lighthouse scores
6. **Theme Flash**: Verify no white flash on dark mode startup

## Performance Optimizations

- CSS-in-JS via Tailwind (no external CSS files)
- Minimal JavaScript (only CSS `<details>` for FAQ)
- SVG icons (no image files)
- Responsive images (no lazy loading needed)
- SEO-friendly semantic HTML

## Browser Support

- Modern browsers (Chrome, Firefox, Safari, Edge)
- Mobile browsers (iOS Safari, Chrome Android)
- Graceful degradation for older browsers

## Future Enhancements

- Add testimonials section
- Add pricing tiers
- Add demo video section
- Add blog post previews
- Add webinar/training section
- Add case studies
- Add integration partners showcase
