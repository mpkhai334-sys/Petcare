import { useId } from 'react'

export function Input({
  id,
  label,
  error,
  hint,
  leftIcon,
  rightElement,
  className = '',
  ref,
  ...props
}) {
  const generatedId = useId()
  const inputId = id || generatedId
  const messageId = error || hint ? `${inputId}-message` : undefined

  return (
    <div className="space-y-1.5">
      {label ? (
        <label htmlFor={inputId} className="block text-sm font-semibold text-slate-700">
          {label}
        </label>
      ) : null}

      <div className="relative">
        {leftIcon ? (
          <span className="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
            {leftIcon}
          </span>
        ) : null}

        <input
          id={inputId}
          ref={ref}
          aria-invalid={error ? 'true' : undefined}
          aria-describedby={messageId}
          className={`w-full rounded-xl border bg-white py-2.5 text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:ring-2 ${
            leftIcon ? 'pl-10' : 'pl-3.5'
          } ${rightElement ? 'pr-10' : 'pr-3.5'} ${
            error
              ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20'
              : 'border-slate-200 focus:border-teal-500 focus:ring-teal-500/20'
          } ${className}`}
          {...props}
        />

        {rightElement ? (
          <div className="absolute inset-y-0 right-2.5 flex items-center">{rightElement}</div>
        ) : null}
      </div>

      {error ? (
        <p id={messageId} className="text-xs font-medium text-rose-600">{error}</p>
      ) : hint ? (
        <p id={messageId} className="text-xs text-slate-500">{hint}</p>
      ) : null}
    </div>
  )
}
