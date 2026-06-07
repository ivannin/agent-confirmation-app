# Agent Confirmation App — Design Specification

## 1. Concept & Vision

**Guardian** — приложение-страж, которое обеспечивает человеческий контроль над действиями AI-агента. Это не просто форма подтверждения — это момент, когда пользователь явно говорит "Да, я это разрешаю". Дизайн должен передавать **спокойную уверенность**: пользователь находится в безопасности, процесс прозрачен, каждое действие осмысленно.

Визуальный язык — **"Secure Serenity"**: тёмная тема с глубокими градиентами, мягкое свечение на акцентных элементах, плавные переходы состояний. Как high-end banking app, но без корпоративной скуки. Технологично, но человечно.

## 2. Design Language

### Aesthetic Direction: Dark Crystalline

Вдохновение: glassmorphism встречает brutalist clarity. Многослойные полупрозрачные поверхности на глубоком тёмном фоне. Светящиеся акценты создают ощущение "живого" интерфейса. Контрастные, но не кричащие цвета.

### Color Palette

```
Background Deep:    #08080C   (самый глубокий слой)
Background Base:    #0F0F14   (основной фон)
Surface Primary:    #1A1A22   (карточки, панели)
Surface Elevated:   #242430   (hover/active состояния)
Border Subtle:      #2E2E3A   (границы, разделители)

Text Primary:       #F4F4F6   (заголовки, важный текст)
Text Secondary:     #9898A6   (вторичный текст, подписи)
Text Muted:         #5C5C6E   (placeholder, disabled)

Accent Primary:     #6366F1   (индиго — основной акцент, CTAs)
Accent Glow:        #818CF8   (светящийся вариант для hover)
Accent Muted:       #4F46E5   (pressed состояние)

Success:            #22C55E   (подтверждено)
Success Glow:       #4ADE80   (свечение успеха)
Success BG:         #052E16   (фон success-сообщений)

Warning:            #F59E0B   (истекает скоро)
Warning BG:         #451A03   (фон предупреждений)

Error:              #EF4444   (ошибка)
Error Glow:         #F87171   (свечение ошибки)
Error BG:           #450A0A   (фон ошибок)

Passkey Gradient:   linear-gradient(135deg, #6366F1 0%, #8B5CF6 50%, #D946EF 100%)
```

### Typography

**Font Family:** Inter (Google Fonts)

```
Display:    Inter Bold, 700, 32px/40px, tracking -0.02em  (заголовки страниц)
Heading:    Inter Semibold, 600, 24px/32px, tracking -0.01em (секции)
Title:      Inter Medium, 500, 18px/28px (карточки, элементы)
Body:       Inter Regular, 400, 16px/24px (основной текст)
Caption:    Inter Regular, 400, 14px/20px (подписи, мета)
Mono:       JetBrains Mono, 500, 20px/28px, tracking 0.05em (коды подтверждения)
```

### Spatial System

**Base unit:** 4px

```
spacing-xs:  4px   (внутри紧凑 элементов)
spacing-sm:  8px   (между密切相关 элементами)
spacing-md:  16px  (padding карточек, секции)
spacing-lg:  24px  (между секциями)
spacing-xl:  32px  (маржины контейнеров)
spacing-2xl: 48px  (крупные отступы)
```

**Container widths:**
- Mobile: 100% - 32px (padding 16px each side)
- Tablet: 720px max
- Desktop: 960px max

**Border Radius:**
- Buttons/Inputs: 12px
- Cards: 16px
- Modals: 24px
- Full-round (avatars): 50%

### Motion Philosophy

Движение — это **обратная связь**, не украшение. Каждая анимация сообщает что-то пользователю.

**Timing functions:**
- Micro-interactions: 150ms ease-out (hover, focus)
- State transitions: 250ms ease-in-out (изменение состояния)
- Entrance animations: 350ms cubic-bezier(0.16, 1, 0.3, 1) (spring-like)
- Success celebration: 500ms с bounce

**Key animations:**
- Page load: элементы появляются с fade + slight upward translate (staggered 50ms)
- Code selection: scale 1.02 + border glow
- Success state: checkmark draws + confetti-like particle burst
- Error shake: horizontal 3-cycle shake (150ms total)
- Passkey prompt: fingerprint icon pulse

### Visual Assets

**Icons:** Lucide Icons — 24px/20px, stroke-width 1.5
- Shield, Lock, Key, Fingerprint, CheckCircle, XCircle, AlertTriangle, Clock, User

**Decorative:**
- Subtle gradient orbs behind main content (blur 100px, opacity 0.3)
- Grain texture overlay (optional, very subtle)
- Glow effects on interactive elements using box-shadow

**Empty states:** Simple line illustrations, monochrome

## 3. Layout & Structure

### Information Architecture

```
┌─────────────────────────────────────────┐
│           CONFIRMATION PAGE              │
│  ┌───────────────────────────────────┐  │
│  │         Step Indicator            │  │
│  │  ○──────○──────○  (3 steps)       │  │
│  └───────────────────────────────────┘  │
│                                         │
│  ┌───────────────────────────────────┐  │
│  │     Context Card (agent info)     │  │
│  │     "Command from agent: ..."      │  │
│  └───────────────────────────────────┘  │
│                                         │
│  ┌───────────────────────────────────┐  │
│  │        Choose Your Code           │  │
│  │   ┌─────┐ ┌─────┐ ┌─────┐        │  │
│  │   │ XXXX │ │ YYYY │ │ ZZZZ │       │  │
│  │   └─────┘ └─────┘ └─────┘        │  │
│  │   (large tap targets, shuffled)   │  │
│  └───────────────────────────────────┘  │
│                                         │
│  ┌───────────────────────────────────┐  │
│  │       Passkey Auth Prompt         │  │
│  │     "Use your fingerprint..."      │  │
│  └───────────────────────────────────┘  │
│                                         │
│           ┌─────────────┐               │
│           │   LOGO/     │               │
│           │   Footer    │               │
│           └─────────────┘               │
└─────────────────────────────────────────┘
```

### Page Flow

**Confirmation Page — 3-Step Wizard:**
1. **Code Selection** — пользователь видит контекст и выбирает код
2. **Passkey Verification** — системный prompt + кастомный overlay
3. **Result** — success/error state

**Account Page:**
1. Header с email + logout
2. Passkeys section (список карточек)
3. Add new passkey CTA
4. Footer

### Responsive Strategy

**Mobile-first breakpoints:**
- Base: 320px - 767px (mobile)
- md: 768px - 1023px (tablet)
- lg: 1024px+ (desktop)

**Touch targets:** минимум 44x44px для всех интерактивных элементов

**Code cards:** на мобильных — вертикальный stack или 2+1 grid, на планшетах — 3-column grid

**Typography scaling:**
- Mobile: -2px от базового размера
- Desktop: +2px от базового размера

## 4. Features & Interactions

### 4.1 Confirmation Page

#### Context Display
- Показывает краткий контекст операции (request_id)
- Время до истечения с countdown timer
- Визуальный индикатор срочности при < 2 минутах

#### Code Selection Step
**Visual:** 3 большие карточки с кодами (JetBrains Mono, 24px), shuffled позиции

**Interaction:**
- Tap → карточка получает selected state (scale 1.02, border glow indigo)
- После selection → smooth transition к Passkey step
- Повторный tap на другую карточку — снимает выбор с первой

**Edge cases:**
- Все 3 карточки кликабельны, но только одна — правильная
- После 2 неудачных попыток — кнопки disabled, показан error state

#### Passkey Step
**Triggered:** автоматически после выбора кода

**Flow:**
1. Custom overlay появляется: "Подтвердите с помощью Passkey"
2. Fingerprint/key icon анимируется (pulse)
3. Native browser passkey prompt вызывается
4. Success → переход к Result step
5. Error → shake animation, retry button

**States:**
- Waiting: pulsing icon + "Используйте Face ID, Touch ID или ключ безопасности"
- Authenticating: spinner + "Проверяем..."
- Error: error icon + сообщение + "Попробовать снова" button

#### Result Step
**Success:**
- Large checkmark animation (draw effect)
- Заголовок: "Подтверждено"
- Subtext: "Агент получил уведомление"
- Auto-redirect через 3 секунды или tap для возврата

**Failure:**
- Error icon с shake
- Attempt 1: "Подтверждение не выполнено. Попробуйте ещё раз"
- Attempt 2+: "Слишком много попыток. Запросите новую ссылку у агента"
- Кнопка "На главную"

**Expired:**
- Clock icon
- "Ссылка истекла"
- "Срок действия ссылки закончился. Запросите новую у агента"

### 4.2 Account Page

#### Header
- User email display
- Session expiry countdown
- Logout button (local, не API)

#### Passkeys List
**Card content:**
- Key name (editable)
- Created date
- Device type icon (phone/computer)
- Delete button (с confirmation dialog)

**Empty state:**
- Shield icon (large, muted)
- "У вас пока нет ключей безопасности"
- "Добавьте Passkey для быстрого подтверждения"

**Delete confirmation:**
- Modal с предупреждением
- "Это действие нельзя отменить"
- Cancel / Delete buttons

#### Add Passkey Flow
1. Tap "Добавить Passkey"
2. Native registration prompt
3. On success: toast "Passkey добавлен", список обновляется
4. On error: toast с ошибкой

### 4.3 Error States

**API errors:**
- Network error: retry button
- 404 (session not found): "Сессия не найдена"
- 401: "Не авторизованы" (редирект на error page)

**Passkey errors:**
- Not supported: "Ваш браузер не поддерживает Passkey"
- Not enrolled: "Сначала добавьте Passkey в настройках"
- Cancelled: graceful return to code selection

## 5. Component Inventory

### Button

```
Variants:    Primary, Secondary, Ghost, Danger
Sizes:      Small (36px), Medium (44px), Large (52px)
States:     Default, Hover (+glow), Active (pressed), Disabled (opacity 0.5), Loading (spinner)

Primary:    bg: accent, text: white, glow on hover
Secondary:  bg: surface-elevated, border: border-subtle, text: text-primary
Ghost:      bg: transparent, text: text-secondary
Danger:     bg: error, text: white
```

### Code Card

```
Size:       Full-width on mobile, ~160px on desktop
Height:     80px (mobile), 100px (desktop)
Border:     1px border-subtle, 2px accent (selected)
BG:         surface-primary → surface-elevated (hover)
States:     Default, Hover, Selected, Disabled

Content:    Mono font, 24px, centered, letter-spacing 0.1em
Animation:  scale(1.02) + box-shadow glow on select
```

### Card (Base)

```
Padding:    spacing-md
Radius:     16px
BG:         surface-primary
Border:     1px border-subtle
Shadow:     0 4px 24px rgba(0,0,0,0.2)
```

### Input Field

```
Height:     48px
Padding:    0 spacing-md
Border:     1px border-subtle, 2px accent (focus)
BG:         surface-primary
States:     Default, Focus (glow border), Error (red border), Disabled
```

### Toast Notification

```
Position:   Bottom center, 24px from edge
Width:      calc(100% - 48px), max 400px
Padding:    spacing-md
Radius:     12px
BG:         surface-elevated
Animation:  Slide up + fade in, auto-dismiss 4s
Types:      Success (green left border), Error (red), Info (accent)
```

### Modal

```
Overlay:    rgba(8,8,12,0.8) + blur(4px)
Container:  centered, max-width 400px
Padding:    spacing-lg
Radius:     24px
Animation:  Fade in overlay, scale + fade in container
```

### Step Indicator

```
Height:     4px dots
Diameter:   8px (inactive), 12px (active)
Colors:     muted (pending), accent (current), success (complete)
Line:       2px, same colors, opacity 0.3 for pending
```

### Countdown Timer

```
Size:       Caption
Format:     "Истечёт через X:XX"
Colors:     Normal (text-secondary), Warning (<2min, warning color)
Animation:  Pulse when <30s
```

## 6. Technical Approach

### Styling

- Pure CSS (no frameworks) — single `styles.css` file
- CSS Custom Properties for theming
- Mobile-first media queries
- BEM-like naming convention

### File Structure (Frontend)

```
public/assets/
├── css/
│   ├── variables.css    (CSS custom properties)
│   ├── base.css         (reset, typography, utilities)
│   ├── components.css   (buttons, cards, forms)
│   ├── layouts.css      (page layouts, responsive)
│   └── animations.css   (keyframes, transitions)
│   └── main.css         (imports all above)
├── js/
│   ├── app.js           (main entry, event binding)
│   ├── confirm.js       (confirmation page logic)
│   ├── account.js       (account page logic)
│   ├── passkey.js       (WebAuthn wrapper)
│   └── utils.js         (helpers, fetch wrapper)
└── fonts/
    └── (Inter, JetBrains Mono via Google Fonts CDN)
```

### CSS Architecture

```css
:root {
    /* Colors */
    --bg-deep: #08080C;
    --bg-base: #0F0F14;
    --surface-primary: #1A1A22;
    /* ... */
    
    /* Spacing */
    --space-xs: 4px;
    --space-sm: 8px;
    /* ... */
    
    /* Transitions */
    --transition-fast: 150ms ease-out;
    --transition-base: 250ms ease-in-out;
    --transition-spring: 350ms cubic-bezier(0.16, 1, 0.3, 1);
}
```

### JavaScript Architecture

**Module pattern (vanilla JS):**
```javascript
// Each page is a self-contained module
const ConfirmationPage = (function() {
    // Private state
    let selectedCode = null;
    
    // Public init
    function init(token) { ... }
    
    // Return public API
    return { init };
})();
```

**State management:** Simple module state, no external libs

**WebAuthn abstraction:**
```javascript
const PasskeyService = {
    async register(email) { ... },      // Returns creationOptions
    async verifyRegistration(attestation) { ... },
    async authenticate(allowedCreds) { ... },  // Returns assertion
    async verifyAssertion(assertion, code) { ... }
};
```

### Progressive Enhancement

1. Core functionality works without JS (basic page render via PHP SSR)
2. JS enhances: animations, WebAuthn flow, auto-refresh states
3. Passkey auth degrades gracefully: if JS fails, show manual retry
4. No JS framework — vanilla JS for minimal footprint

### Performance Targets

- First Contentful Paint: < 1.5s
- Time to Interactive: < 2s
- CSS + JS total: < 50KB gzipped
- Lighthouse Performance: > 90

### Accessibility

- All interactive elements keyboard-accessible
- Focus states visible (custom styled)
- ARIA labels on icon-only buttons
- Color contrast ratio: > 4.5:1 for all text
- Reduced motion: respect `prefers-reduced-motion`
- Screen reader: semantic HTML throughout
