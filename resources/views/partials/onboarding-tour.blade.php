{{--
    First-time user onboarding tour.
    - Steps are keyed by route name.
    - "Seen" flag persists in localStorage per route, so each page auto-runs once.
    - Anchors are picked up from `data-tour="<key>"` attributes on the page.
--}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/shepherd.js@11.2.0/dist/css/shepherd.css">
<script src="https://cdn.jsdelivr.net/npm/shepherd.js@11.2.0/dist/js/shepherd.min.js"></script>
<style>
    .shepherd-element { max-width: 380px; border-radius: 12px; }
    .shepherd-header { background: linear-gradient(135deg,#4f46e5,#06b6d4) !important; border-top-left-radius:12px; border-top-right-radius:12px; }
    .shepherd-title { color:#fff !important; font-weight:600; }
    .shepherd-text { color:#1f2937; font-size:.92rem; line-height:1.4; }
    .shepherd-button { background:#4f46e5; color:#fff; border-radius:8px; padding:.4rem .9rem; }
    .shepherd-button.secondary { background:#e5e7eb; color:#374151; }
    .shepherd-button:hover { filter: brightness(1.05); }
    .shepherd-cancel-icon { color:#fff !important; opacity:.85; }
    .sq-tour-btn { background: rgba(79,70,229,.08); color:#4f46e5; border:1px solid rgba(79,70,229,.2); }
    .sq-tour-btn:hover { background: rgba(79,70,229,.15); color:#312e81; }
</style>
<script>
(function () {
    if (typeof Shepherd === 'undefined') return;

    const routeName = @json(optional(request()->route())->getName() ?? '');

    // Per-route tour definitions. `attachTo` uses `[data-tour="<key>"]` selectors.
    // Each step also gets default buttons unless overridden.
    const TOURS = {
        'loans.dashboard': [
            { title: 'Welcome to your portal', text: "This is your dashboard. It shows your contributions, any active loan, and your next payment at a glance." },
            { title: 'Save first', text: 'Start by topping up your fund balance. Your contributions also unlock how much you can borrow.', attachTo: 'nav-contribute' },
            { title: 'Apply for a loan', text: 'When you need cash, apply here. The fund lends at a much lower rate than commercial banks.', attachTo: 'nav-apply' },
            { title: 'Buy out a bank loan', text: 'This is our flagship feature: we pay off your bank, you repay us at the in-house rate. Less interest, more savings.', attachTo: 'nav-buyout' },
            { title: 'Track & repay', text: 'See your repayment schedule under My Loans, and post payments under Repay.', attachTo: 'nav-my' },
            { title: 'Need a refresher?', text: 'You can replay this tour anytime by clicking the “Take a tour” button at the top.', attachTo: 'tour-replay' },
        ],
        'loans.contribute': [
            { title: 'Top up your fund', text: 'Pick a contribution type and amount, then submit. Voluntary contributions are added immediately to your savings.' },
        ],
        'loans.apply': [
            { title: 'Standard loan application', text: 'Tell us the principal and term. The system will check affordability (40% of salary) and your contribution multiple cap before approval.' },
        ],
        'loans.buyout': [
            { title: 'Buy out your bank loan', text: 'Fill in your existing lender details and current payoff balance. We will refund the bank and switch you to our lower in-house rate.' },
            { title: 'See your savings', text: 'As you type, this panel shows how much interest you would save versus staying with the bank over the full term.', attachTo: 'buyout-savings' },
            { title: 'Submit when ready', text: 'Upload the settlement letter if you have it — admins use it to pay the bank directly. You can still submit without one.', attachTo: 'buyout-submit' },
        ],
        'loans.my': [
            { title: 'Your loans', text: 'See every loan you’ve had with the fund, with status, balance, and full repayment history.' },
        ],
        'loans.repay': [
            { title: 'Post a repayment', text: 'Enter the amount you’re paying. Payments go to interest first, then principal, across your oldest unpaid installments.' },
        ],
        'loans.admin.fund': [
            { title: 'Fund overview', text: 'Health snapshot for the whole fund — balance, contributions, disbursed, interest earned.' },
            { title: 'Watch the Queued tile', text: 'When this is non-zero, buy-outs are waiting on liquidity. They auto-release when contributions or repayments top the fund back up.', attachTo: 'admin-queued-tile' },
            { title: 'Review applications', text: 'Pending and approved loans live here. The red “queued” pill tells you how many are blocked on liquidity.', attachTo: 'admin-review-btn' },
        ],
        'loans.admin.applications': [
            { title: 'Pending applications', text: 'New employee requests land here. Approve or reject — approvals move down to “ready to disburse”.' },
            { title: 'Disburse approved loans', text: 'Click Disburse to release the funds. If the fund is short, the loan is queued (not lost) and auto-released later.' },
            { title: 'Queued — waiting on liquidity', text: 'Buy-outs that couldn’t be funded immediately wait here in FIFO order. Use “Try release now” when the fund is back up.', attachTo: 'admin-queued-section' },
        ],
        'loans.admin.all': [
            { title: 'Every loan ever', text: 'Full history across all employees, all statuses. Use search and status filters to drill in.' },
        ],
        'profile': [
            { title: 'Your profile', text: 'Update your contact info and password. Admins can also see two-factor settings here.' },
        ],
    };

    const steps = TOURS[routeName];
    if (!steps || !steps.length) return;

    const storageKey = 'slpTour:' + routeName;

    function buildTour() {
        const tour = new Shepherd.Tour({
            useModalOverlay: true,
            defaultStepOptions: {
                cancelIcon: { enabled: true },
                scrollTo: { behavior: 'smooth', block: 'center' },
                classes: 'shadow-lg',
                arrow: true,
            },
        });

        steps.forEach((step, i) => {
            const opts = {
                id: 'step-' + i,
                title: step.title,
                text: step.text,
                buttons: [
                    ...(i > 0 ? [{ text: 'Back', classes: 'secondary', action: () => tour.back() }] : []),
                    { text: i === steps.length - 1 ? 'Got it' : 'Next', action: () => tour.next() },
                ],
            };
            if (step.attachTo) {
                // Skip silently if the anchor isn't on the page.
                const el = document.querySelector('[data-tour="' + step.attachTo + '"]');
                if (!el) return;
                opts.attachTo = { element: el, on: step.on || 'bottom' };
            }
            tour.addStep(opts);
        });

        tour.on('complete', () => localStorage.setItem(storageKey, '1'));
        tour.on('cancel',   () => localStorage.setItem(storageKey, '1'));
        return tour;
    }

    window.startTour = function (force) {
        if (!force && localStorage.getItem(storageKey)) return;
        const tour = buildTour();
        if (tour && tour.steps && tour.steps.length) tour.start();
    };

    // Auto-run for first-time visitors.
    document.addEventListener('DOMContentLoaded', () => window.startTour(false));
})();
</script>
