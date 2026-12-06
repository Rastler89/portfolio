import { fadeIn } from '@/lib/motion-transition';
import { motion } from 'framer-motion';
import type { ReactNode } from 'react';

interface MotionTransitionProps {
    children: ReactNode;
    position: 'right' | 'bottom';
    className?: string;
}

const MotionTransition = ({ children, position, className }: MotionTransitionProps) => {
    return (
        <motion.div variants={fadeIn(position)} initial="hidden" animate="visible" exit="hidden" className={className}>
            {children}
        </motion.div>
    );
};

export default MotionTransition;
