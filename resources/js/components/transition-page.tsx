import { transitionVariantsPage } from '@/lib/motion-transition';
import { AnimatePresence, motion } from 'framer-motion';

const TransitionPage = () => {
    return (
        <AnimatePresence mode="wait">
            <div>
                <motion.div
                    className="fixed top-0 right-full bottom-0 z-30 w-screen bg-[#2e2257]"
                    variants={transitionVariantsPage}
                    initial="initial"
                    animate="animate"
                    exit="exit"
                    transition={{ delay: 0.2, duration: 0.6, ease: 'easeInOut' }}
                ></motion.div>
            </div>
        </AnimatePresence>
    );
};

export default TransitionPage;
