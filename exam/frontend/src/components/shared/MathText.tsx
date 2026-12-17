import katex from 'katex';
import 'katex/dist/katex.min.css';

export function MathText({ latex, className }: { latex?: string | null; className?: string }) {
  if (!latex) return null;
  try {
    const html = katex.renderToString(latex, { throwOnError: false, displayMode: false });
    return <span className={className} dangerouslySetInnerHTML={{ __html: html }} />;
  } catch {
    return <code className={className}>{latex}</code>;
  }
}
