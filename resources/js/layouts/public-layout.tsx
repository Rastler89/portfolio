import Header from '@/components/header';
import Navbar from '@/components/navbar';
import type { ReactNode } from 'react';

const PublicLayout = ({ children }: { children: ReactNode }) => {
    return (
        <>
            <Navbar />
            <Header />
            {children}
        </>
    );
};

export default PublicLayout;
