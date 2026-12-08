import type { LucideIcon } from 'lucide-react';
import {
    CloudRain,
    Droplets,
    Flame,
    FlaskConical,
    Flower2,
    Hospital,
    Pill,
} from 'lucide-react';

export type LandingPartner = {
    id: string;
    name: string;
    title: string | null;
    address: string | null;
    type: string;
    logo_url: string | null;
};

export type AssistanceCard = {
    id: string;
    title: string;
    summary: string;
    asked: string[];
    tab: string;
    icon: LucideIcon;
};

export const assistanceCards: AssistanceCard[] = [
    {
        id: 'as-hospital',
        title: 'Hospital Bill',
        summary:
            'Help with the remaining hospital bill of an admitted patient.',
        asked: [
            'Illness / diagnosis',
            'Total bill amount',
            'Hospital (payee)',
            'Date of admission',
        ],
        tab: 'hospital',
        icon: Hospital,
    },
    {
        id: 'as-medicine',
        title: 'Medicine',
        summary: 'Help buying prescribed or maintenance medicines.',
        asked: ['Illness / diagnosis'],
        tab: 'medicine',
        icon: Pill,
    },
    {
        id: 'as-laboratories',
        title: 'Laboratory & Procedures',
        summary: 'Help paying for laboratory tests and medical procedures.',
        asked: ['Illness / diagnosis', 'Procedure / treatment'],
        tab: 'laboratories',
        icon: FlaskConical,
    },
    {
        id: 'as-dialysis',
        title: 'Dialysis',
        summary: 'Help with the cost of dialysis sessions.',
        asked: ['Illness / diagnosis'],
        tab: 'dialysis',
        icon: Droplets,
    },
    {
        id: 'as-burial',
        title: 'Burial',
        summary: 'Help with funeral and burial expenses of a family member.',
        asked: [
            'Name of deceased',
            'Cause of death',
            'Total bill amount',
            'Funeral home (payee)',
        ],
        tab: 'burial',
        icon: Flower2,
    },
    {
        id: 'as-fire',
        title: 'Fire Victims',
        summary:
            'Help for families whose home or belongings were lost to fire.',
        asked: ['Date of incident', 'Belongings damaged or lost'],
        tab: 'fire',
        icon: Flame,
    },
    {
        id: 'as-disaster',
        title: 'Disaster Victims',
        summary: 'Help for families affected by a disaster.',
        asked: ['Date of disaster', 'Cause of illness / injury', 'Time'],
        tab: 'disaster',
        icon: CloudRain,
    },
];

export const otherAssistance = [
    'Family Food Pack',
    'Other Food Items',
    'Hygiene or Sleeping Kit',
    'Assistive Device and Technologies',
    'Rice',
    'Psychosocial First Aid',
    'Social Work Counseling',
    'Referral to other agencies',
];

export type RequirementTab = {
    id: string;
    label: string;
    icon: LucideIcon;
    bring: string[];
};

const proofOfIncident =
    'Proof of the incident, such as a certification from the barangay, BFP, or MDRRMO';

export const requirementTabs: RequirementTab[] = [
    {
        id: 'hospital',
        label: 'Hospital Bill',
        icon: Hospital,
        bring: [
            'Medical Abstract',
            'Statement of Account',
            'Promissory Note',
            'Discharge Summary',
        ],
    },
    {
        id: 'medicine',
        label: 'Medicine',
        icon: Pill,
        bring: ['Prescription', 'Quotation/Charge Slip', 'Medical Abstract'],
    },
    {
        id: 'laboratories',
        label: 'Laboratory & Procedures',
        icon: FlaskConical,
        bring: [
            'Laboratory Request',
            'Quotation/Charge Slip',
            'Medical Abstract',
        ],
    },
    {
        id: 'dialysis',
        label: 'Dialysis',
        icon: Droplets,
        bring: [
            'Treatment Protocol',
            'Medical Abstract',
            'Quotation/Charge Slip',
        ],
    },
    {
        id: 'burial',
        label: 'Burial',
        icon: Flower2,
        bring: ['Death Certificate', 'Funeral Contract', 'Death Summary'],
    },
    {
        id: 'fire',
        label: 'Fire Victims',
        icon: Flame,
        bring: [proofOfIncident],
    },
    {
        id: 'disaster',
        label: 'Disaster Victims',
        icon: CloudRain,
        bring: [proofOfIncident],
    },
];

export const everyRequest = [
    'Valid ID',
    'Referral Letter (if you were referred by another office)',
];

export const proofOfIncome = [
    'Certificate of Employment',
    'Contract of Employment',
    'Income Tax Return (ITR)',
];

export const preparedByOffice = [
    'General Intake Sheet',
    'Justification',
    'Social Case Study',
];

export const steps = [
    {
        n: '01',
        title: 'Prepare your requirements',
        body: 'Check the list for your assistance type and bring a valid ID. Representatives bring their own ID too.',
    },
    {
        n: '02',
        title: 'Get a queue number',
        body: 'Take a ticket at the kiosk. Seniors, PWDs and pregnant women can choose the priority lane; ID is checked at the counter.',
    },
    {
        n: '03',
        title: 'Interview and assessment',
        body: 'A social worker interviews you, prepares the intake sheet and case summary, and checks your eligibility.',
    },
    {
        n: '04',
        title: 'Release',
        body: 'Approved assistance is released as a Guarantee Letter, Cash Advance or Cheque.',
    },
];

export const navItems = [
    { href: '#services', label: 'Assistance' },
    { href: '#how', label: 'How it works' },
    { href: '#partners', label: 'Partners' },
    { href: '#requirements', label: 'Requirements' },
    { href: '#faq', label: 'FAQ' },
    { href: '#contact', label: 'Contact' },
];
