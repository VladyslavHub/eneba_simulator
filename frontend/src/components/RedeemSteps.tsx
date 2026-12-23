// Where each platform takes a key. Unknown platforms get the general wording.
const PLACES: Record<string, string> = {
  Steam: 'the Steam app, under Games, then "Activate a Product on Steam"',
  Xbox: 'the Microsoft Store on your console or PC, under "Redeem code"',
  PlayStation: 'the PlayStation Store, under "Redeem Codes"',
  Nintendo: 'the Nintendo eShop, under "Enter Code"',
}

// What happens after the code is entered.
const RESULTS: Record<string, string> = {
  Game: 'download the game',
  'Gift card': 'the credit is added to your balance',
  Software: 'install the program',
  Subscription: 'your membership starts',
}

export default function RedeemSteps({ category, platform }: { category: string; platform: string }) {
  return (
    <section className="rounded-lg bg-panel p-4">
      <h2 className="mb-2 text-xl font-bold">How to redeem</h2>
      <ol className="list-decimal space-y-1 pl-5">
        <li>Pay for your order and copy the key from it.</li>
        <li>Open {PLACES[platform] ?? `the program or website named on the product, on ${platform}`}.</li>
        <li>Paste the key and {RESULTS[category] ?? 'follow the instructions'}.</li>
      </ol>
      <p className="mt-2 text-sm text-muted">This is a demo, so these keys do not work on real stores.</p>
    </section>
  )
}
