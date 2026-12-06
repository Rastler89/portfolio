import MotionTransition from './transition-component';

import type { Image } from '@/types/public';

const Avatar = ({ image }: { image?: Image | null }) => {
    if (!image) return null;

    return (
        <MotionTransition position="bottom" className="right-0 bottom-0 hidden md:absolute md:inline-block">
            <img src={image.url} width="300" height="300" className="h-auto w-96" alt={image.alt ?? ''} />
        </MotionTransition>
    );
};

export default Avatar;
