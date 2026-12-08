import { useId } from 'react'

export function Textarea({
  id,
  label,
  error,
  hint,
  rows = 3,
  className = '',
  ref,
  ...props
}) {
  const generatedId = useId()
  const textareaId = id || generatedId
  const messageId = error || hint ? `${textareaId}-message` : undefined

  return (
    <div className="space-y-1.5">
      {label ? (
        <label htmlFor={textareaId} className="block text-sm font-semibold text-slate-700">
          {label}
        </label>
      ) : null}

      <textarea
        id={textareaId}
        ref={ref}
        rows={rows}
        aria-invalid={error ? 'true' : undefined}
        aria-describedby={messageId}
        className={`w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:ring-2 ${
          error
            ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20'
            : 'border-slate-200 focus:border-teal-500 focus:ring-teal-500/20'
        } ${className}`}
        {...props}
      />

      {error ? (
        <p id={messageId} className="text-xs font-medium text-rose-600">{error}</p>
      ) : hint ? (
        <p id={messageId} className="text-xs text-slate-500">{hint}</p>
      ) : null}
    </div>
  )
}
