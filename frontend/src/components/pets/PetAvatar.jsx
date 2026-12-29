import { useEffect, useState } from 'react'
import { PawPrint } from 'lucide-react'
import { apiClient, isSameApiOrigin } from '@/api/client'

const SIZE_CLASSES = {
  sm: { box: 'h-10 w-10 rounded-xl', icon: 'h-4 w-4' },
  md: { box: 'h-14 w-14 rounded-2xl', icon: 'h-6 w-6' },
  lg: { box: 'h-20 w-20 rounded-2xl', icon: 'h-8 w-8' },
}

const SPECIES_TINT = {
  cat: 'bg-teal-50 text-teal-600 border-teal-100',
  dog: 'bg-amber-50 text-amber-600 border-amber-100',
  other: 'bg-slate-100 text-slate-500 border-slate-200',
}

export function PetAvatar({ photoUrl, name, species = 'other', size = 'sm', className = '' }) {
  const [loaded, setLoaded] = useState({ source: null, blobUrl: null })

  useEffect(() => {
    if (!photoUrl || !isSameApiOrigin(photoUrl)) {
      return undefined
    }

    const controller = new AbortController()
    let active = true
    let createdObjectUrl = null

    apiClient
      .get(photoUrl, { responseType: 'blob', signal: controller.signal })
      .then((response) => {
        if (!active || !(response?.data instanceof Blob)) {
          return
        }
        createdObjectUrl = URL.createObjectURL(response.data)
        setLoaded({ source: photoUrl, blobUrl: createdObjectUrl })
      })
      .catch(() => {
        if (active) {
          setLoaded({ source: photoUrl, blobUrl: null })
        }
      })

    return () => {
      active = false
      controller.abort()
      if (createdObjectUrl) {
        URL.revokeObjectURL(createdObjectUrl)
      }
    }
  }, [photoUrl])

  const dimensions = SIZE_CLASSES[size] || SIZE_CLASSES.sm
  const tint = SPECIES_TINT[species] || SPECIES_TINT.other
  const displaySrc = photoUrl && loaded.source === photoUrl ? loaded.blobUrl : null

  return (
    <div
      className={`relative inline-flex shrink-0 items-center justify-center overflow-hidden border ${dimensions.box} ${
        displaySrc ? 'border-slate-200 bg-slate-100' : tint
      } ${className}`}
    >
      {displaySrc ? (
        <img
          src={displaySrc}
          alt={`Foto ${name || 'hewan peliharaan'}`}
          loading="lazy"
          decoding="async"
          className="h-full w-full object-cover"
        />
      ) : (
        <PawPrint aria-hidden="true" className={dimensions.icon} />
      )}
    </div>
  )
}
