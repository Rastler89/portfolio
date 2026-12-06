import MotionTransition from './transition-component';

const Avatar = () => {
    return (
        <MotionTransition position="bottom" className="right-0 bottom-0 hidden md:absolute md:inline-block">
            <img src="/avatar.png" width="300" height="300" className="h-auto w-96" alt="Avatar" />
        </MotionTransition>
    );
};

export default Avatar;
