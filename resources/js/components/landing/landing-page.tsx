import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BadgeCheck,
    Banknote,
    Check,
    ChevronDown,
    ClipboardList,
    CreditCard,
    FileText,
    Flower2,
    HeartHandshake,
    Hospital,
    Info,
    LogIn,
    Mail,
    MapPin,
    Menu,
    MessageCircle,
    Search,
    ShieldCheck,
    Ticket,
    X,
    type LucideIcon,
} from 'lucide-react';
import { useState, type KeyboardEvent, type ReactNode } from 'react';
import { dashboard, login } from '@/routes';
import '../../../css/landing.css';
import {
    assistanceCards,
    everyRequest,
    navItems,
    otherAssistance,
    preparedByOffice,
    proofOfIncome,
    requirementTabs,
    steps,
    type LandingPartner,
} from '@/components/landing/content';

const requirementNote =
    'Bring the originals for your assistance type. The social worker confirms the list during your visit and will say if a photocopy is needed.';

function Mark({
    icon: Icon,
    className = 'ic',
}: {
    icon: LucideIcon;
    className?: string;
}) {
    return <Icon className={className} strokeWidth={1.75} aria-hidden="true" />;
}

function Arrow() {
    return <Mark icon={ArrowRight} className="ic ic-s" />;
}

function DocList({
    items,
    muted = false,
    icon = FileText,
}: {
    items: string[];
    muted?: boolean;
    icon?: LucideIcon;
}) {
    return (
        <ul className={muted ? 'req-list muted' : 'req-list'}>
            {items.map((item) => (
                <li key={item}>
                    <Mark icon={icon} className="ic ic-s" />
                    <span>{item}</span>
                </li>
            ))}
        </ul>
    );
}

function typeLabel(type: string): string {
    if (type === 'hospital') {
        return 'Hospital';
    }

    if (type === 'burial') {
        return 'Funeral home';
    }

    return 'Facility';
}

function partnerIcon(type: string): LucideIcon {
    return type === 'burial' ? Flower2 : Hospital;
}

export default function LandingPage({
    partners,
}: {
    partners: LandingPartner[];
}) {
    const { auth } = usePage().props;
    const signedIn = auth.user !== null && auth.user !== undefined;
    const [menuOpen, setMenuOpen] = useState(false);
    const [tab, setTab] = useState(requirementTabs[0].id);
    const [query, setQuery] = useState('');
    const [facility, setFacility] = useState<'all' | 'hospital' | 'burial'>(
        'all',
    );
    const [openFaq, setOpenFaq] = useState<Record<string, boolean>>({
        hospitals: true,
    });

    const active =
        requirementTabs.find((item) => item.id === tab) ?? requirementTabs[0];
    const needle = query.trim().toLowerCase();
    const visiblePartners = partners.filter((partner) => {
        const typeOk = facility === 'all' || partner.type === facility;
        const haystack = [partner.name, partner.title, partner.address]
            .filter((part) => part !== null && part !== '')
            .join(' ')
            .toLowerCase();

        return typeOk && (needle === '' || haystack.includes(needle));
    });

    function closeMenu() {
        setMenuOpen(false);
    }

    function selectTab(id: string) {
        setTab(id);
    }

    function onTabKey(event: KeyboardEvent<HTMLButtonElement>, index: number) {
        const last = requirementTabs.length - 1;
        let next = index;

        if (event.key === 'ArrowRight') {
            next = index === last ? 0 : index + 1;
        } else if (event.key === 'ArrowLeft') {
            next = index === 0 ? last : index - 1;
        } else if (event.key === 'Home') {
            next = 0;
        } else if (event.key === 'End') {
            next = last;
        } else {
            return;
        }

        event.preventDefault();
        const nextTab = requirementTabs[next];
        setTab(nextTab.id);
        document.getElementById(`tab-${nextTab.id}`)?.focus();
    }

    const facilityOptions = [
        { id: 'all', label: 'All' },
        { id: 'hospital', label: 'Hospitals' },
        { id: 'burial', label: 'Funeral homes' },
    ] as const;

    function onFacilityKey(
        event: KeyboardEvent<HTMLButtonElement>,
        index: number,
    ) {
        const last = facilityOptions.length - 1;
        let next = index;

        if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
            next = index === last ? 0 : index + 1;
        } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
            next = index === 0 ? last : index - 1;
        } else {
            return;
        }

        event.preventDefault();
        const option = facilityOptions[next];
        setFacility(option.id);
        document.getElementById(`facility-${option.id}`)?.focus();
    }

    const faqs: { id: string; question: string; answer: ReactNode }[] = [
        {
            id: 'hospitals',
            question:
                'Which hospitals are connected to the Provincial Government?',
            answer: (
                <p>
                    Hospitals and funeral homes that accept the Province&apos;s
                    Guarantee Letter are listed as payees in AMS. A payee is the
                    institution the Province issues payment to. Search the
                    current list under{' '}
                    <a href="#partners">Partner facilities</a>.
                </p>
            ),
        },
        {
            id: 'requirements',
            question: 'What are the requirements?',
            answer: (
                <p>
                    Every request needs a <strong>valid ID</strong>, plus the
                    documents for your type of assistance. For example, a
                    hospital bill needs the medical abstract, statement of
                    account and promissory note, and burial needs the death
                    certificate and funeral contract. See{' '}
                    <a href="#requirements">Requirements by assistance type</a>.
                </p>
            ),
        },
        {
            id: 'who',
            question: 'Who can apply?',
            answer: (
                <p>
                    AMS records applicants living in the 10 cities and
                    municipalities of Davao del Sur: Bansalan, Digos City,
                    Hagonoy, Kiblawan, Magsaysay, Malalag, Matanao, Padada,
                    Santa Cruz, Sulop. Priority sectors include solo parents,
                    senior citizens, persons with disability, pregnant women,
                    indigenous peoples, distressed OFWs, women in crisis and
                    families in GIDAS areas. The social worker checks
                    eligibility during the interview.
                </p>
            ),
        },
        {
            id: 'representative',
            question: 'Can a family member or representative apply for me?',
            answer: (
                <p>
                    Yes. AMS records the <strong>client</strong> (the person
                    applying) separately from the <strong>beneficiary</strong>{' '}
                    (the patient or person being helped) and asks how they are
                    related, for example spouse, child, parent, sibling or
                    grandchild.
                </p>
            ),
        },
        {
            id: 'representative-docs',
            question: 'What documents does a representative need?',
            answer: (
                <p>
                    Bring your own valid ID and the beneficiary&apos;s documents
                    for the assistance type. The social worker will say if
                    anything else is needed.
                </p>
            ),
        },
        {
            id: 'duration',
            question: 'How long does it take?',
            answer: (
                <p>
                    After the interview, your request goes through{' '}
                    <span className="pill s-review">For review</span> then{' '}
                    <span className="pill s-approved">Approved</span> before it
                    is <span className="pill s-released">Released</span>. A
                    Guarantee Letter is valid for 15 calendar days after you
                    receive it, so submit it to the hospital or funeral home
                    within that time.
                </p>
            ),
        },
        {
            id: 'release',
            question: 'How will I receive the assistance?',
            answer: (
                <p>
                    Depending on the assessment, assistance is released as a{' '}
                    <strong>Guarantee Letter</strong> addressed to the hospital
                    or funeral home, as a <strong>Cash Advance</strong>, or by{' '}
                    <strong>Cheque</strong>. A Guarantee Letter is not
                    convertible to cash. The Province pays the institution after
                    it submits the Statement of Account.
                </p>
            ),
        },
        {
            id: 'status',
            question: 'How do I check the status of my request?',
            answer: (
                <p>
                    Every request is given a <strong>control number</strong>.
                    Keep it and quote it when you follow up at the PSWDO
                    counter.
                </p>
            ),
        },
        {
            id: 'office',
            question: 'Where is the office and when is it open?',
            answer: (
                <p>
                    PSWDO Building, Capitol Compound, Brgy. Matti, Digos City,
                    Davao del Sur. Ask at the office for the current hours. See{' '}
                    <a href="#contact">Contact</a>.
                </p>
            ),
        },
        {
            id: 'privacy',
            question: 'How is my personal information protected?',
            answer: (
                <p>
                    Your information is handled under the{' '}
                    <strong>Data Privacy Act of 2012 (RA 10173)</strong>. Case
                    records are kept in the confidential file of PSWDO. Contact
                    numbers and birthdates are encrypted in AMS, and public
                    screens such as the kiosk and the waiting-area TV show only
                    ticket numbers, never names.
                </p>
            ),
        },
    ];

    const accountHref = signedIn ? dashboard() : login();
    const accountLabel = signedIn ? 'Dashboard' : 'Staff sign in';

    return (
        <div className="ams-landing">
            <Head title="Assistance Management System">
                <meta
                    head-key="description"
                    name="description"
                    content="How to get medical, burial and crisis assistance from the Provincial Social Welfare and Development Office of Davao del Sur."
                />
            </Head>
            <a className="skip" href="#main">
                Skip to content
            </a>
            <header className="topbar" id="top">
                <div className="wrap topbar-in">
                    <a className="brand" href="#top" aria-label="AMS home">
                        <img
                            src="/images/province-seal.png"
                            alt="Province of Davao del Sur official seal"
                            width={36}
                            height={36}
                        />
                        <span className="brand-mark">AMS</span>
                        <span className="brand-sub">
                            Assistance Management
                            <br />
                            System
                        </span>
                    </a>
                    <nav aria-label="Primary" className="nav">
                        <ul>
                            {navItems.map((item) => (
                                <li key={item.href}>
                                    <a href={item.href}>{item.label}</a>
                                </li>
                            ))}
                        </ul>
                    </nav>
                    <div className="topbar-cta">
                        <Link
                            className="btn btn-ghost-dark signin"
                            href={accountHref}
                        >
                            <Mark
                                icon={signedIn ? BadgeCheck : LogIn}
                                className="ic ic-s"
                            />
                            {accountLabel}
                        </Link>
                        <button
                            className="menu-btn"
                            type="button"
                            aria-expanded={menuOpen}
                            aria-controls="mnav"
                            aria-label={menuOpen ? 'Close menu' : 'Open menu'}
                            onClick={() => setMenuOpen((open) => !open)}
                        >
                            <Mark icon={menuOpen ? X : Menu} />
                        </button>
                    </div>
                </div>
                <nav
                    id="mnav"
                    className="mnav"
                    aria-label="Mobile"
                    hidden={!menuOpen}
                >
                    <ul>
                        {navItems.map((item) => (
                            <li key={item.href}>
                                <a href={item.href} onClick={closeMenu}>
                                    {item.label}
                                </a>
                            </li>
                        ))}
                        <li>
                            <Link href={accountHref} onClick={closeMenu}>
                                {accountLabel}
                            </Link>
                        </li>
                    </ul>
                </nav>
            </header>

            <main id="main">
                <section className="hero-shell" aria-labelledby="hero-h">
                    <div className="hero">
                        <Orbits />
                        <div className="hero-glow" aria-hidden="true" />
                        <div className="hero-in">
                            <p className="eyebrow-dark">
                                <span className="dot" />
                                Provincial Social Welfare and Development Office
                                · Crisis Intervention Unit
                            </p>
                            <h1 id="hero-h">
                                <span className="l1">
                                    <span className="it">Assistance</span>{' '}
                                    <span className="mono">for families</span>
                                </span>
                                <span className="l2">
                                    <span className="mono">in crisis,</span>{' '}
                                    <span className="it">made clear</span>
                                </span>
                            </h1>
                            <p className="lead">
                                Medical, burial and disaster assistance from the
                                Province of Davao del Sur. Check what to bring,
                                get a queue number at the office, and know what
                                happens next.
                            </p>
                            <div className="cta-row">
                                <a className="btn-cut" href="#requirements">
                                    <span>Check requirements</span>
                                    <Arrow />
                                </a>
                                <a className="btn btn-outline-dark" href="#how">
                                    <Mark icon={Ticket} className="ic ic-s" />
                                    How to get a queue number
                                </a>
                            </div>
                            <div className="hero-cards">
                                <div className="hcard">
                                    <Mark
                                        icon={CreditCard}
                                        className="ic hc-ic"
                                    />
                                    <h2>3 ways to receive help</h2>
                                    <p>
                                        Guarantee Letter to the hospital or
                                        funeral home, Cash Advance, or Cheque.
                                    </p>
                                </div>
                                <div className="hcard">
                                    <Mark
                                        icon={ShieldCheck}
                                        className="ic hc-ic"
                                    />
                                    <h2>Your name stays private</h2>
                                    <p>
                                        Kiosk and waiting-area screens show
                                        ticket numbers only. Protected under RA
                                        10173.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section
                    className="sec"
                    id="services"
                    aria-labelledby="services-h"
                >
                    <div className="wrap">
                        <div className="sec-head">
                            <p className="eyebrow">01 / Assistance</p>
                            <h2 id="services-h">
                                What we can{' '}
                                <span className="it">help with</span>
                            </h2>
                            <p className="sec-lead">
                                These are the assistance types handled through
                                AMS. The social worker decides the type and
                                amount after your interview.
                            </p>
                        </div>
                        <div className="agrid">
                            {assistanceCards.map((card) => (
                                <article
                                    key={card.id}
                                    className="acard"
                                    aria-labelledby={card.id}
                                >
                                    <div className="acard-ic">
                                        <Mark icon={card.icon} />
                                    </div>
                                    <h3 id={card.id}>{card.title}</h3>
                                    <p>{card.summary}</p>
                                    <p className="mini-label">
                                        You will be asked for
                                    </p>
                                    <ul className="chips">
                                        {card.asked.map((item) => (
                                            <li key={item}>{item}</li>
                                        ))}
                                    </ul>
                                    <a
                                        className="link"
                                        href="#requirements"
                                        onClick={() => selectTab(card.tab)}
                                    >
                                        See requirements <Arrow />
                                    </a>
                                </article>
                            ))}
                            <article
                                className="acard acard-dark"
                                aria-labelledby="as-unsure"
                            >
                                <div className="acard-ic">
                                    <Mark icon={HeartHandshake} />
                                </div>
                                <h3 id="as-unsure">Not sure which one fits?</h3>
                                <p>
                                    Come in anyway. The social worker matches
                                    your situation to the right assistance
                                    during the interview.
                                </p>
                                <a className="link" href="#how">
                                    See how it works <Arrow />
                                </a>
                            </article>
                        </div>
                        <div className="other">
                            <p className="mini-label">
                                Also available on assessment
                            </p>
                            <ul className="chips chips-lg">
                                {otherAssistance.map((item) => (
                                    <li key={item}>{item}</li>
                                ))}
                            </ul>
                        </div>
                    </div>
                </section>

                <section
                    className="sec sec-alt"
                    id="how"
                    aria-labelledby="how-h"
                >
                    <div className="wrap">
                        <div className="sec-head">
                            <p className="eyebrow">02 / How it works</p>
                            <h2 id="how-h">
                                Four steps,{' '}
                                <span className="it">one visit</span>
                            </h2>
                        </div>
                        <ol className="steps">
                            {steps.map((step, index) => (
                                <li className="step" key={step.n}>
                                    <div className="step-top">
                                        <span className="step-n">{step.n}</span>
                                        <span className="step-ic">
                                            <Mark
                                                icon={
                                                    [
                                                        ClipboardList,
                                                        Ticket,
                                                        MessageCircle,
                                                        Banknote,
                                                    ][index]
                                                }
                                            />
                                        </span>
                                    </div>
                                    <h3>{step.title}</h3>
                                    <p>{step.body}</p>
                                </li>
                            ))}
                        </ol>
                        <div className="flow" aria-label="Request statuses">
                            <p className="mini-label">
                                Your request moves through
                            </p>
                            <ol className="flow-list">
                                {(
                                    [
                                        ['s-draft', 'Draft'],
                                        ['s-review', 'For review'],
                                        ['s-approved', 'Approved'],
                                        ['s-released', 'Released'],
                                    ] as const
                                ).map(([tone, label], index) => (
                                    <li key={label}>
                                        {index > 0 ? (
                                            <span
                                                aria-hidden="true"
                                                className="flow-ar"
                                            >
                                                <Arrow />
                                            </span>
                                        ) : null}
                                        <span className={`pill ${tone}`}>
                                            {label}
                                        </span>
                                    </li>
                                ))}
                            </ol>
                            <p className="small">
                                If something is missing, the request is{' '}
                                <span className="pill s-returned">
                                    Returned
                                </span>{' '}
                                with a remark so you can complete it.
                            </p>
                        </div>
                    </div>
                </section>

                <section
                    className="sec"
                    id="partners"
                    aria-labelledby="partners-h"
                >
                    <div className="wrap">
                        <div className="sec-head">
                            <p className="eyebrow">03 / Partner facilities</p>
                            <h2 id="partners-h">
                                Partner hospitals{' '}
                                <span className="it">and funeral homes</span>
                            </h2>
                            <p className="sec-lead">
                                Guarantee Letters are addressed to these
                                institutions, and the Province pays them
                                directly.
                            </p>
                        </div>
                        <div className="ptools">
                            <label className="search" htmlFor="psearch">
                                <Mark icon={Search} className="ic ic-s" />
                                <span className="sr">
                                    Search partner facilities
                                </span>
                                <input
                                    id="psearch"
                                    type="search"
                                    placeholder="Search by name or town"
                                    autoComplete="off"
                                    value={query}
                                    onChange={(event) =>
                                        setQuery(event.target.value)
                                    }
                                />
                            </label>
                            <div
                                className="seg"
                                role="radiogroup"
                                aria-label="Facility type"
                            >
                                {facilityOptions.map((option, index) => {
                                    const selected = facility === option.id;

                                    return (
                                        <button
                                            key={option.id}
                                            id={`facility-${option.id}`}
                                            type="button"
                                            role="radio"
                                            aria-checked={selected}
                                            tabIndex={selected ? 0 : -1}
                                            onClick={() =>
                                                setFacility(option.id)
                                            }
                                            onKeyDown={(event) =>
                                                onFacilityKey(event, index)
                                            }
                                        >
                                            {option.label}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                        <p className="pcount" aria-live="polite">
                            Showing {visiblePartners.length} of{' '}
                            {partners.length} facilities
                        </p>
                        {visiblePartners.length > 0 ? (
                            <ul className="plist">
                                {visiblePartners.map((partner) => (
                                    <li className="pcard" key={partner.id}>
                                        {partner.logo_url ? (
                                            <img
                                                className="pcard-logo"
                                                src={partner.logo_url}
                                                alt=""
                                            />
                                        ) : (
                                            <div className="pcard-ic">
                                                <Mark
                                                    icon={partnerIcon(
                                                        partner.type,
                                                    )}
                                                />
                                            </div>
                                        )}
                                        <div className="pcard-body">
                                            <p className="pname">
                                                {partner.name}
                                                {partner.title ? (
                                                    <span className="abbr">
                                                        {partner.title}
                                                    </span>
                                                ) : null}
                                            </p>
                                            {partner.address ? (
                                                <p className="paddr">
                                                    <Mark
                                                        icon={MapPin}
                                                        className="ic ic-xs"
                                                    />
                                                    {partner.address}
                                                </p>
                                            ) : null}
                                        </div>
                                        <span className="ptype">
                                            {typeLabel(partner.type)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <div className="pempty">
                                <Mark icon={Search} />
                                <p>
                                    {partners.length === 0
                                        ? 'No partner facilities are listed yet. Ask at the office if your hospital or funeral home accepts the Guarantee Letter.'
                                        : 'No facility matches your search. Try another name or town, or ask at the office if your hospital accepts the Guarantee Letter.'}
                                </p>
                            </div>
                        )}
                        <p className="note">
                            <Mark icon={Info} className="ic ic-s" />
                            <span>
                                This list is the active hospital and
                                funeral-home payees recorded in AMS.
                            </span>
                        </p>
                    </div>
                </section>

                <section
                    className="sec sec-alt"
                    id="requirements"
                    aria-labelledby="req-h"
                >
                    <div className="wrap">
                        <div className="sec-head">
                            <p className="eyebrow">04 / Requirements</p>
                            <h2 id="req-h">
                                What to bring,{' '}
                                <span className="it">by assistance type</span>
                            </h2>
                        </div>
                        <div className="tabs">
                            <div
                                className="tablist"
                                role="tablist"
                                aria-label="Assistance type"
                            >
                                {requirementTabs.map((item, index) => {
                                    const selected = item.id === active.id;

                                    return (
                                        <button
                                            key={item.id}
                                            type="button"
                                            role="tab"
                                            id={`tab-${item.id}`}
                                            aria-controls={`tp-${item.id}`}
                                            aria-selected={selected}
                                            tabIndex={selected ? 0 : -1}
                                            onClick={() => selectTab(item.id)}
                                            onKeyDown={(event) =>
                                                onTabKey(event, index)
                                            }
                                        >
                                            <Mark
                                                icon={item.icon}
                                                className="ic ic-s"
                                            />
                                            {item.label}
                                        </button>
                                    );
                                })}
                            </div>
                            <div
                                className="tabpanel"
                                role="tabpanel"
                                id={`tp-${active.id}`}
                                aria-labelledby={`tab-${active.id}`}
                                tabIndex={0}
                            >
                                <div className="req-grid">
                                    <div className="req-col req-main">
                                        <h3>{active.label}: bring these</h3>
                                        <DocList items={active.bring} />
                                        <p
                                            className="mini-label"
                                            style={{ marginTop: 20 }}
                                        >
                                            For every request
                                        </p>
                                        <DocList items={everyRequest} />
                                    </div>
                                    <div className="req-col">
                                        <h4>Proof of income (if asked)</h4>
                                        <DocList items={proofOfIncome} muted />
                                        <h4>Prepared by the office</h4>
                                        <p className="small">
                                            You do not need to bring these. The
                                            social worker completes them during
                                            your interview.
                                        </p>
                                        <DocList
                                            items={preparedByOffice}
                                            muted
                                            icon={Check}
                                        />
                                    </div>
                                </div>
                                <p className="note">
                                    <Mark icon={Info} className="ic ic-s" />
                                    <span>{requirementNote}</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <section className="sec" id="faq" aria-labelledby="faq-h">
                    <div className="wrap faq-grid">
                        <div className="sec-head faq-head">
                            <p className="eyebrow">05 / FAQ</p>
                            <h2 id="faq-h">
                                Questions <span className="it">people ask</span>
                            </h2>
                            <p className="sec-lead">
                                Can&apos;t find your answer? Visit the office or
                                message PSWDO.
                            </p>
                            <a className="btn btn-outline" href="#contact">
                                <Mark
                                    icon={MessageCircle}
                                    className="ic ic-s"
                                />
                                Contact PSWDO
                            </a>
                        </div>
                        <div className="acc">
                            {faqs.map((item, index) => {
                                const expanded = openFaq[item.id] === true;
                                const buttonId = `fq-b-${item.id}`;
                                const panelId = `fq-p-${item.id}`;

                                return (
                                    <div className="acc-item" key={item.id}>
                                        <h3>
                                            <button
                                                type="button"
                                                className="acc-btn"
                                                id={buttonId}
                                                aria-expanded={expanded}
                                                aria-controls={panelId}
                                                onClick={() =>
                                                    setOpenFaq((current) => ({
                                                        ...current,
                                                        [item.id]: !expanded,
                                                    }))
                                                }
                                            >
                                                <span className="acc-n">
                                                    {String(index + 1).padStart(
                                                        2,
                                                        '0',
                                                    )}
                                                </span>
                                                <span className="acc-q">
                                                    {item.question}
                                                </span>
                                                <span className="acc-ic">
                                                    <Mark
                                                        icon={ChevronDown}
                                                        className="ic ic-s"
                                                    />
                                                </span>
                                            </button>
                                        </h3>
                                        <div
                                            className="acc-panel"
                                            id={panelId}
                                            role="region"
                                            aria-labelledby={buttonId}
                                            hidden={!expanded}
                                        >
                                            <div className="acc-inner">
                                                {item.answer}
                                            </div>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </section>

                <section
                    className="sec sec-tight"
                    id="contact"
                    aria-labelledby="contact-h"
                >
                    <div className="wrap">
                        <div className="contact">
                            <div className="contact-main">
                                <p className="eyebrow eyebrow-on-dark">
                                    06 / Visit us
                                </p>
                                <h2 id="contact-h">
                                    <span className="it">
                                        Provincial Social Welfare
                                    </span>
                                    <br />
                                    <span className="mono">
                                        and development office
                                    </span>
                                </h2>
                                <ul className="clist">
                                    <li>
                                        <Mark icon={MapPin} />
                                        <div>
                                            <strong>
                                                PSWDO Building, Capitol Compound
                                            </strong>
                                            <br />
                                            Brgy. Matti, Digos City, Davao del
                                            Sur
                                        </div>
                                    </li>
                                    <li>
                                        <Mark icon={Mail} />
                                        <div>
                                            <strong>Email</strong>
                                            <br />
                                            <a href="mailto:pdavaosur2@gmail.com">
                                                pdavaosur2@gmail.com
                                            </a>
                                        </div>
                                    </li>
                                    <li>
                                        <Mark icon={MessageCircle} />
                                        <div>
                                            <strong>Facebook</strong>
                                            <br />
                                            PSWDO DavaoSur
                                        </div>
                                    </li>
                                </ul>
                            </div>
                            <div
                                className="map"
                                role="img"
                                aria-label="PSWDO Building, Capitol Compound, Digos City"
                            >
                                <svg
                                    viewBox="0 0 400 300"
                                    preserveAspectRatio="xMidYMid slice"
                                    aria-hidden="true"
                                >
                                    <g
                                        fill="none"
                                        stroke="#3f3f46"
                                        strokeWidth="1"
                                        strokeDasharray="0.1 6"
                                        strokeLinecap="round"
                                    >
                                        <circle cx="200" cy="150" r="60" />
                                        <circle cx="200" cy="150" r="110" />
                                        <circle cx="200" cy="150" r="170" />
                                    </g>
                                    <path
                                        d="M0 210 C 120 180 160 120 400 90"
                                        stroke="#27272a"
                                        strokeWidth="14"
                                        fill="none"
                                    />
                                    <path
                                        d="M90 0 L 150 300"
                                        stroke="#27272a"
                                        strokeWidth="10"
                                        fill="none"
                                    />
                                </svg>
                                <div className="map-pin">
                                    <Mark icon={MapPin} />
                                </div>
                                <span className="map-tag">
                                    Capitol Compound, Digos City
                                </span>
                            </div>
                        </div>
                    </div>
                </section>
            </main>

            <footer className="foot">
                <div className="wrap">
                    <div className="foot-top">
                        <div className="foot-brand">
                            <a className="brand brand-foot" href="#top">
                                <img
                                    src="/images/province-seal.png"
                                    alt=""
                                    width={32}
                                    height={32}
                                />
                                <span className="brand-mark">AMS</span>
                            </a>
                            <p>
                                Assistance Management System of the Provincial
                                Government of Davao del Sur, run by the
                                Provincial Social Welfare and Development
                                Office.
                            </p>
                        </div>
                        <nav aria-label="Footer">
                            <ul className="foot-links">
                                {navItems.map((item) => (
                                    <li key={item.href}>
                                        <a href={item.href}>{item.label}</a>
                                    </li>
                                ))}
                                <li>
                                    <Link href={accountHref}>
                                        {accountLabel}
                                    </Link>
                                </li>
                            </ul>
                        </nav>
                    </div>
                    <div className="privacy" id="privacy">
                        <Mark icon={ShieldCheck} />
                        <p>
                            <strong>Privacy notice.</strong> The Provincial
                            Government of Davao del Sur collects the personal
                            information in your intake (names, address, contact
                            number, birthdate, family details and supporting
                            documents) only to assess and release your
                            assistance. It is processed in line with the Data
                            Privacy Act of 2012 (RA 10173), kept in the
                            confidential files of PSWDO, and shared only with
                            the institution named on your Guarantee Letter or as
                            required by law. To access or correct your data,
                            contact PSWDO at the office or at{' '}
                            <a href="mailto:pdavaosur2@gmail.com">
                                pdavaosur2@gmail.com
                            </a>
                            .
                        </p>
                    </div>
                    <div className="foot-bot">
                        <p>
                            © {new Date().getFullYear()} Provincial Government
                            of Davao del Sur
                        </p>
                        <p className="mono-s">AMS</p>
                    </div>
                </div>
            </footer>
        </div>
    );
}

function Orbits() {
    return (
        <svg
            className="orbits"
            viewBox="0 0 1200 720"
            preserveAspectRatio="xMidYMid slice"
            aria-hidden="true"
        >
            <g
                fill="none"
                stroke="#52525b"
                strokeWidth="1.2"
                strokeLinecap="round"
                strokeDasharray="0.1 7"
            >
                <g className="orb orb-a">
                    <g transform="rotate(-14 300 420)">
                        <path
                            id="mpA"
                            d="M -220 420 a 520 230 0 1 0 1040 0 a 520 230 0 1 0 -1040 0"
                        />
                        <circle r="3" fill="#a1a1aa" stroke="none">
                            <animateMotion
                                dur="52s"
                                repeatCount="indefinite"
                                begin="-20s"
                            >
                                <mpath href="#mpA" />
                            </animateMotion>
                        </circle>
                        <circle r="2.5" fill="#1F64E0" stroke="none">
                            <animateMotion
                                dur="52s"
                                repeatCount="indefinite"
                                begin="-44s"
                            >
                                <mpath href="#mpA" />
                            </animateMotion>
                        </circle>
                    </g>
                </g>
                <g className="orb orb-b">
                    <g transform="rotate(22 900 330)">
                        <path
                            id="mpB"
                            d="M 470 330 a 430 300 0 1 1 860 0 a 430 300 0 1 1 -860 0"
                        />
                        <circle
                            r="3.5"
                            fill="#1F64E0"
                            stroke="none"
                            className="glow"
                        >
                            <animateMotion
                                dur="38s"
                                repeatCount="indefinite"
                                begin="-9s"
                            >
                                <mpath href="#mpB" />
                            </animateMotion>
                        </circle>
                    </g>
                </g>
                <g className="orb orb-c">
                    <path
                        id="mpC"
                        d="M 840 560 a 170 170 0 1 1 340 0 a 170 170 0 1 1 -340 0"
                    />
                    <circle r="3" fill="#a1a1aa" stroke="none">
                        <animateMotion dur="24s" repeatCount="indefinite">
                            <mpath href="#mpC" />
                        </animateMotion>
                    </circle>
                </g>
                <path d="M-40 160 C 260 40, 520 120, 640 260 S 1000 520, 1260 380" />
            </g>
            <g
                className="orb-extra"
                fill="none"
                stroke="#52525b"
                strokeWidth="1"
                strokeLinecap="round"
                strokeDasharray="0.12 8"
                opacity="0.5"
            >
                <g className="orb orb-d">
                    <g transform="rotate(-8 600 400)">
                        <path d="M -80 400 a 680 380 0 1 0 1360 0 a 680 380 0 1 0 -1360 0" />
                    </g>
                </g>
                <g className="orb orb-e">
                    <g transform="rotate(18 155 600)">
                        <path d="M 25 600 a 130 115 0 1 0 260 0 a 130 115 0 1 0 -260 0" />
                    </g>
                </g>
            </g>
        </svg>
    );
}
