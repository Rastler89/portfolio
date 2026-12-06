import MotionTransition from './transition-component';

const AvatarServices = () => {
    return (
        <MotionTransition position="right" className="bottom-0 left-0 hidden md:absolute md:inline-block">
            <img src="/services1.png" width="300" height="300" className="h-auto w-96" alt="Servicios" />
        </MotionTransition>
    );
};

export default AvatarServices;
