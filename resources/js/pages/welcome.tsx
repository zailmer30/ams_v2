import LandingPage from '@/components/landing/landing-page';
import type { LandingPartner } from '@/components/landing/content';

export default function Welcome({ partners }: { partners: LandingPartner[] }) {
    return <LandingPage partners={partners} />;
}
