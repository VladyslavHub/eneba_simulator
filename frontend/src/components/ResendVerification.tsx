import { useMutation } from '@tanstack/react-query'
import { apiPost, errorText } from '../api/client'

/** Why something is blocked, with a button that sends the verification email again. */
export default function ResendVerification({ message }: { message: string }) {
  const resend = useMutation({ mutationFn: () => apiPost('/email/resend') })

  return (
    <div className="space-y-1 text-sm">
      <p>{message}</p>
      {resend.isSuccess ? (
        <p role="status" className="font-bold">
          Email sent. Check your inbox and spam folder.
        </p>
      ) : (
        <button type="button" onClick={() => resend.mutate()} disabled={resend.isPending} className="cursor-pointer text-accent underline">
          {resend.isPending ? 'Sending…' : 'Resend email'}
        </button>
      )}
      {resend.isError && (
        <p role="alert" className="font-bold text-accent">
          {errorText(resend.error)}
        </p>
      )}
    </div>
  )
}
