import type { Config } from 'tailwindcss';
export default { content: ['./app/**/*.{ts,tsx}'], theme: { extend: { colors: { ink: '#14243A', muted: '#64748B', line: '#E2E8F0', success: '#22C55E' }, boxShadow: { card: '0 10px 30px rgba(20,36,58,.06)' } } }, plugins: [] } satisfies Config;
