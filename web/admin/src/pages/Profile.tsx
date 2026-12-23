import { useMutation } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { ApiError } from '@orvyx/api-client'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { FormField } from '../components/FormField'
import { toast } from '../components/Toast'
import { fieldErrors } from '../lib/crud'
import { checkPasswordChange, type PasswordForm } from '../lib/profile'
import { ImagePanel } from '../components/ImagePanel'
import { loadUser } from '../auth/oauth'
import { PinForm } from '../station/PinForm'
import type { Me } from '../types'

const emptyPassword: PasswordForm = { current_password: '', password: '', password_confirmation: '' }
const save = 'btn btn-primary'

/** Own account: every personal detail, the photo and the password. Changing the email asks for the current password. */
export function ProfilePage() {
  const user = useAuth((s) => s.user)
  const setUser = useAuth((s) => s.setUser)

  const update = (body: Record<string, unknown>) => api.request('PATCH', '/v1/me', { body }) as Promise<{ data: Me }>

  const detailKeys = ['name', 'email', 'phone', 'employee_code', 'designation_id', 'department_id', 'address'] as const
  const fromUser = () => Object.fromEntries(detailKeys.map((k) => [k, String((user as unknown as Record<string, unknown> | null)?.[k] ?? '')])) as Record<(typeof detailKeys)[number], string>
  const [details, setDetails] = useState(fromUser)
  // Lists may have changed since sign-in.
  useEffect(() => {
    loadUser().catch(() => undefined)
  }, [])
  const choices = (rows?: { id: number; name: string }[]) => rows?.map((r) => ({ value: r.id, label: r.name }))
  const designations = choices(user?.designation_options)
  const departments = choices(user?.department_options)
  const [confirmPassword, setConfirmPassword] = useState('')
  const [nameErrors, setNameErrors] = useState<Record<string, string>>({})
  const emailChanged = details.email !== (user?.email ?? '')
  const rename = useMutation({
    mutationFn: () => update({ ...details, ...(emailChanged ? { current_password: confirmPassword } : {}) }),
    onSuccess: ({ data }) => {
      setUser(data)
      setConfirmPassword('')
      toast.success('Profile saved')
    },
    onError: (error) => {
      setNameErrors(fieldErrors(error))
      toast.error('Could not save the profile')
    },
  })

  const [pw, setPw] = useState(emptyPassword)
  const [pwErrors, setPwErrors] = useState<Record<string, string>>({})
  const change = useMutation({
    mutationFn: () => update({ ...pw }),
    onSuccess: () => {
      setPw(emptyPassword)
      setPwErrors({})
      toast.success('Password changed. Other sessions were signed out.')
    },
    onError: (error) => {
      setPwErrors(fieldErrors(error))
      toast.error(error instanceof ApiError && error.status === 422 ? 'Please fix the highlighted fields' : 'Could not change the password')
    },
  })
  const setField = (key: keyof PasswordForm) => (value: unknown) => setPw((p) => ({ ...p, [key]: String(value) }))

  return (
    <section className="max-w-xl space-y-8">
      <h1 className="text-2xl font-semibold">Profile</h1>

      <ImagePanel endpoint="/v1/me/image" label="Photo" previewClass="size-24 rounded-full object-cover" hint="JPEG, PNG or WebP." image={(user as { image?: { url: string } | null } | null)?.image} onChange={() => void loadUser()} />

      <form
        className="space-y-3"
        noValidate
        onSubmit={(e) => {
          e.preventDefault()
          setNameErrors({})
          rename.mutate()
        }}
      >
        <h2 className="text-lg font-semibold">Details</h2>
        <FormField label="Name" name="name" required value={details.name} error={nameErrors.name} onChange={(v) => setDetails((d) => ({ ...d, name: String(v) }))} />
        <FormField label="Email" name="email" required value={details.email} error={nameErrors.email} onChange={(v) => setDetails((d) => ({ ...d, email: String(v) }))} />
        {emailChanged && (
          <FormField label="Current password" name="current_password" type="password" hint="Needed to change your email." value={confirmPassword} error={nameErrors.current_password} onChange={(v) => setConfirmPassword(String(v))} />
        )}
        <FormField label="Phone" name="phone" value={details.phone} error={nameErrors.phone} onChange={(v) => setDetails((d) => ({ ...d, phone: String(v) }))} />
        <FormField label="Employee code" name="employee_code" value={details.employee_code} error={nameErrors.employee_code} onChange={(v) => setDetails((d) => ({ ...d, employee_code: String(v) }))} />
        <FormField label="Designation" name="designation_id" type="select" options={designations} value={details.designation_id} error={nameErrors.designation_id} onChange={(v) => setDetails((d) => ({ ...d, designation_id: String(v) }))} />
        <FormField label="Department" name="department_id" type="select" options={departments} value={details.department_id} error={nameErrors.department_id} onChange={(v) => setDetails((d) => ({ ...d, department_id: String(v) }))} />
        <FormField label="Address" name="address" type="textarea" value={details.address} error={nameErrors.address} onChange={(v) => setDetails((d) => ({ ...d, address: String(v) }))} />
        <button type="submit" disabled={rename.isPending} className={save}>
          Save
        </button>
      </form>

      <form
        className="space-y-3"
        noValidate
        onSubmit={(e) => {
          e.preventDefault()
          const problems = checkPasswordChange(pw)
          setPwErrors(problems)
          if (Object.keys(problems).length === 0) change.mutate()
        }}
      >
        <h2 className="text-lg font-semibold">Password</h2>
        <FormField label="Current password" name="current_password" type="password" value={pw.current_password} error={pwErrors.current_password} onChange={setField('current_password')} />
        <FormField label="New password" name="password" type="password" hint="At least 8 characters." value={pw.password} error={pwErrors.password} onChange={setField('password')} />
        <FormField label="Confirm new password" name="password_confirmation" type="password" value={pw.password_confirmation} error={pwErrors.password_confirmation} onChange={setField('password_confirmation')} />
        <button type="submit" disabled={change.isPending} className={save}>
          Change password
        </button>
      </form>
      {!useAuth.getState().user?.is_station && <PinForm />}
    </section>
  )
}
