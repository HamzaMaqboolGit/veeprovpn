'use client';
import { AnimatePresence, motion, type MotionProps } from 'framer-motion';
import type { ButtonHTMLAttributes } from 'react';
import { motionConfig } from './animation.config';

export function AnimatedPage({ children, pageKey }: { children: React.ReactNode; pageKey: string }) {
  return <AnimatePresence mode="sync"><motion.div key={pageKey} initial={{ opacity: 0, x: 8 }} animate={{ opacity: 1, x: 0 }} exit={{ opacity: 0, x: -8 }} transition={{ duration: motionConfig.page, ease: motionConfig.ease }}>{children}</motion.div></AnimatePresence>;
}
export function AnimatedCard({ children, delay = 0, className = '' }: { children: React.ReactNode; delay?: number; className?: string }) { return <motion.div className={className} initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: .2, delay, ease: motionConfig.ease }}>{children}</motion.div>; }
export function AnimatedButton({ children, className = '', ...props }: MotionProps & ButtonHTMLAttributes<HTMLButtonElement> & { children: React.ReactNode; className?: string }) { return <motion.button className={className} whileHover={{ y: -1 }} whileTap={{ scale: .97 }} transition={{ duration: motionConfig.button, ease: motionConfig.ease }} {...props}>{children}</motion.button>; }
