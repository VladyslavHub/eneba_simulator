// Where each platform takes a key. Unknown platforms get the general wording.
const PLACES: Record<string, string> = {
  Steam: 'the Steam app, under Games, then "Activate a Product on Steam"',
  Xbox: 'the Microsoft Store on your console or PC, under "Redeem code"',
  PlayStation: 'the PlayStation Store, under "Redeem Codes"',
  Nintendo: 'the Nintendo eShop, under "Enter Code"',
}

export default function RedeemSteps({ platform }: { platform: string }) {
  return (
    <section className="rounded-lg bg-panel p-4">
      <h2 className="mb-2 text-xl font-bold">How to redeem</h2>
      <ol className="list-decimal space-y-1 pl-5">
        <li>Pay for your order and copy the key from it.</li>
        <li>Open {PLACES[platform] ?? `the ${platform} store`}.</li>
        <li>Paste the key and download the game.</li>
      </ol>
      <p className="mt-2 text-sm text-muted">This is a demo, so these keys do not work on real stores.</p>
    </section>
  )
}
