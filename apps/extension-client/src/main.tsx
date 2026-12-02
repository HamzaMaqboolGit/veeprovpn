import { Component, StrictMode, type ErrorInfo, type ReactNode } from 'react';
import { createRoot } from 'react-dom/client';
import App from '../../extension/app/page';
import '../../extension/app/globals.css';
import './extension.css';

class PopupErrorBoundary extends Component<{ children: ReactNode }, { error: Error | null }> {
  state = { error: null as Error | null };
  static getDerivedStateFromError(error: Error) { return { error }; }
  componentDidCatch(error: Error, info: ErrorInfo) { console.error('VEEPRO popup error', error, info); }
  render() {
    if (this.state.error) return <div className="popup-error"><div className="shield">V</div><h1>VEEPRO</h1><p>The popup could not finish loading.</p><small>{this.state.error.message}</small><button onClick={() => location.reload()}>Retry</button></div>;
    return this.props.children;
  }
}
const root = document.getElementById('root');
if (!root) throw new Error('VEEPRO popup root element is missing');
createRoot(root).render(<StrictMode><PopupErrorBoundary><App /></PopupErrorBoundary></StrictMode>);
