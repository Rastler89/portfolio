import MotionTransition from './transition-component';

const AvatarPortfolio = () => {
    return (
        <MotionTransition position="bottom" className="bottom-0 left-0 hidden md:absolute md:inline-block">
            <img src="/avatar-work.png" width="300" height="300" className="h-auto w-96" alt="Portfolio" />
        </MotionTransition>
    );
};

export default AvatarPortfolio;
