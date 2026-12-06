import { Link } from '@inertiajs/react';
import { TypeAnimation } from 'react-type-animation';

const Introduction = () => {
    return (
        <div className="z-20 w-full bg-darkBg/60">
            <div className="z-20 grid h-full items-center p-6 py-20 md:grid-cols-2 md:py-0">
                <img src="/home1.png" fetchPriority="high" width="400" height="400" className="mx-auto rounded-full md:mx-auto" alt="Foto de perfil" />
                <div className="flex max-w-md flex-col justify-center">
                    <h1 className="mb-5 text-center text-2xl leading-tight md:mb-10 md:text-left md:text-4xl">
                        Si puedes imaginarlo,
                        <TypeAnimation
                            sequence={[
                                'puedes diseñarlo',
                                1000,
                                'puedes estructurarlo',
                                1000,
                                'puedes desarrollarlo',
                                1000,
                                'puedes implementarlo',
                                1000,
                                'puedes crearlo',
                                1000,
                            ]}
                            wrapper="span"
                            repeat={Infinity}
                            speed={50}
                            className="block font-bold text-secondary"
                        />
                    </h1>

                    <p className="mx-auto mb-2 text-xl md:mx-0 md:mb-8">
                        Como desarrollador web, puedo ayudarte a crear tu sitio web o aplicación web, con las tecnologías mas actuales y escalables. Como
                        también crear aplicaciones multiplataforma.
                    </p>

                    <div className="flex items-center justify-center gap-3 md:justify-start md:gap-10">
                        <Link href="/portfolio" className="text-md w-fit cursor-pointer rounded-xl border-2 px-3 py-2 transition-all hover:shadow-xl">
                            Ver proyectos
                        </Link>
                        <Link
                            href="/?show=true"
                            preserveScroll
                            className="text-md w-fit cursor-pointer rounded-xl border-2 border-tertiary px-3 py-2 text-tertiary transition-all hover:shadow-xl hover:shadow-tertiary/60"
                        >
                            Contacta conmigo
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    );
};

export default Introduction;
