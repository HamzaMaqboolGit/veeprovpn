import './globals.css';
import type { Metadata } from 'next';
export const metadata: Metadata = { title: 'VEEPRO', description: 'Secure browser proxy administration.' };
export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) { return <html lang="en"><body>{children}</body></html>; }
