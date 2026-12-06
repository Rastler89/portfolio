import type { Image } from '@/types/public';
import { Link } from '@inertiajs/react';
import { TypeAnimation } from 'react-type-animation';

type Props = {
    headline: string;
    typedPhrases: string[];
    intro: string;
    image: Image | null;
    primaryLabel: string;
    primaryUrl: string;
    contactLabel: string;
};

const Introduction = ({ headline, typedPhrases, intro, image, primaryLabel, primaryUrl, contactLabel }: Props) => {
    // TypeAnimation alterna cada frase con una pausa de 1 s.
    const sequence = typedPhrases.flatMap((phrase) => [phrase, 1000]);

    return (
        <div className="z-20 w-full bg-darkBg/60">
            <div className="z-20 grid h-full items-center p-6 py-20 md:grid-cols-2 md:py-0">
                {image && (
                    <img src={image.url} fetchPriority="high" width="400" height="400" className="mx-auto rounded-full md:mx-auto" alt={image.alt ?? 'Foto de perfil'} />
                )}
                <div className="flex max-w-md flex-col justify-center">
                    <h1 className="mb-5 text-center text-2xl leading-tight md:mb-10 md:text-left md:text-4xl">
                        {headline}
                        {sequence.length > 0 && (
                            <TypeAnimation key={sequence.join('|')} sequence={sequence} wrapper="span" repeat={Infinity} speed={50} className="block font-bold text-secondary" />
                        )}
                    </h1>

                    <p className="mx-auto mb-2 text-xl whitespace-pre-line md:mx-0 md:mb-8">{intro}</p>

                    <div className="flex items-center justify-center gap-3 md:justify-start md:gap-10">
                        {primaryLabel && (
                            <Link href={primaryUrl || '/portfolio'} className="text-md w-fit cursor-pointer rounded-xl border-2 px-3 py-2 transition-all hover:shadow-xl">
                                {primaryLabel}
                            </Link>
                        )}
                        {contactLabel && (
                            <Link
                                href="/?show=true"
                                preserveScroll
                                className="text-md w-fit cursor-pointer rounded-xl border-2 border-tertiary px-3 py-2 text-tertiary transition-all hover:shadow-xl hover:shadow-tertiary/60"
                            >
                                {contactLabel}
                            </Link>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
};

export default Introduction;
