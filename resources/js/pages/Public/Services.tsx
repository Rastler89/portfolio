import AvatarServices from '@/components/avatar-services';
import CircleImage from '@/components/circle-image';
import SeoHead from '@/components/seo-head';
import SliderServices from '@/components/slider-services';
import TransitionPage from '@/components/transition-page';
import type { CmsPage, Service } from '@/types/public';

type Props = {
    page: CmsPage | null;
    services: Service[];
};

export default function Services({ page, services }: Props) {
    const c = page?.content ?? {};

    return (
        <>
            <SeoHead seo={page?.seo} fallbackTitle="Servicios" />
            <TransitionPage />
            <CircleImage />
            <AvatarServices image={c.image} />
            <div className="mx-auto grid h-screen max-w-5xl items-center justify-center gap-6 md:grid-cols-2">
                <div className="mt-20 max-w-[450px]">
                    <h1 className="text-center text-2xl leading-tight md:mt-10 md:text-left md:text-4xl">
                        {c.heading}
                        <span className="font-bold text-secondary"> {c.heading_highlight}</span>
                    </h1>
                    <p className="mb-3 text-center text-xl text-gray-300 md:text-left">
                        {c.intro}
                    </p>
                </div>
                <div>
                    <SliderServices services={services} />
                </div>
            </div>
        </>
    );
}
