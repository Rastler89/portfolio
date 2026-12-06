import type { ReactNode } from 'react';

const ContainerPage = ({ children }: { children: ReactNode }) => {
    return <div className="mx-auto mt-40 w-full max-w-6xl px-4 pb-40 md:px-6 md:pb-0">{children}</div>;
};

export default ContainerPage;
