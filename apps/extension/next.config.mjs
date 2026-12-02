/** @type {import('next').NextConfig} */
const nextConfig = { reactStrictMode: true, ...(process.env.NEXT_OUTPUT === 'export' ? { output: 'export' } : {}) };
export default nextConfig;
