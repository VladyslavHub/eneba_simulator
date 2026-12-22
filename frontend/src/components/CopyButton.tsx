import { useState } from 'react'

export default function CopyButton({ text }: { text: string }) {
  const [label, setLabel] = useState('Copy')

  async function copy() {
    try {
      await navigator.clipboard.writeText(text)
      setLabel('Copied')
    } catch {
      setLabel('Copy failed') // the key can still be selected by hand
    }
  }

  return (
    <button type="button" onClick={copy} aria-label={`${label} ${text}`} className="cursor-pointer bg-accent px-4 py-1 font-bold text-card">
      {label}
    </button>
  )
}
