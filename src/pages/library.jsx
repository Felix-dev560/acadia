import { useState, useEffect } from 'react'
import { Link } from 'react-router-dom'
import {
  getResources,
  getResource,
  downloadResource,
  getInstitutions,
  getFaculties,
  getDepartments,
} from '../services/api'
import '../styles/dashboard.css'

const TYPES = [
  { id: 'past_question', name: 'Past question' },
  { id: 'handout', name: 'Handout' },
  { id: 'note', name: 'Note' },
]
const typeName = (id) => TYPES.find((t) => t.id === id)?.name || id

const EMPTY = { search: '', institution_id: '', department_id: '', type: '', page: 1 }

export default function Library() {
  const [filters, setFilters] = useState(EMPTY)
  const [search, setSearch] = useState('')
  const [facultyId, setFacultyId] = useState('')
  const [institutions, setInstitutions] = useState([])
  const [faculties, setFaculties] = useState([])
  const [departments, setDepartments] = useState([])
  const [result, setResult] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [selected, setSelected] = useState(null)
  const [busyId, setBusyId] = useState(null)
  const [retry, setRetry] = useState(0)

  useEffect(() => {
    getInstitutions()
      .then((res) => setInstitutions(res.data || []))
      .catch(() => setInstitutions([]))
  }, [])

  useEffect(() => {
    setFaculties([])
    if (!filters.institution_id) return
    let stale = false
    getFaculties(filters.institution_id)
      .then((res) => !stale && setFaculties(res.data || []))
      .catch(() => {})
    return () => { stale = true }
  }, [filters.institution_id])

  useEffect(() => {
    setDepartments([])
    if (!facultyId) return
    let stale = false
    getDepartments(facultyId)
      .then((res) => !stale && setDepartments(res.data || []))
      .catch(() => {})
    return () => { stale = true }
  }, [facultyId])

  useEffect(() => {
    let stale = false
    setLoading(true)
    setError('')
    getResources(filters)
      .then((res) => !stale && setResult(res.data))
      .catch(() => !stale && setError('Could not load resources.'))
      .finally(() => !stale && setLoading(false))
    return () => { stale = true }
  }, [filters, retry])

  function update(changes) {
    setSelected(null)
    setFilters((f) => ({ ...f, page: 1, ...changes }))
  }

  async function handleView(id) {
    if (selected?.id === id) return setSelected(null)
    try {
      const res = await getResource(id)
      setSelected(res.data)
    } catch {
      setError('Could not load that resource.')
    }
  }

  async function handleDownload(id) {
    // Open the tab during the click, or popup blockers stop it after the request
    const tab = window.open('', '_blank')
    if (tab) tab.opener = null
    setBusyId(id)
    setError('')
    try {
      const res = await downloadResource(id)
      const { file_url, download_count } = res.data
      if (tab) tab.location.href = file_url
      else window.location.href = file_url
      setResult((r) => ({
        ...r,
        data: r.data.map((x) => (x.id === id ? { ...x, download_count } : x)),
      }))
    } catch {
      tab?.close()
      setError('Download failed. Please try again.')
    } finally {
      setBusyId(null)
    }
  }

  const items = result?.data || []

  return (
    <div className="dash-body">
      <div className="dash-shell">
        <div className="dash-welcome">
          <h1>Resource Library</h1>
          <p><Link to="/dashboard">Back to dashboard</Link></p>
        </div>

        <form
          className="dash-card dash-form"
          onSubmit={(e) => {
            e.preventDefault()
            update({ search: search.trim() })
          }}
        >
          <div className="dash-field">
            <label htmlFor="search">Course code or title</label>
            <input
              id="search"
              className="w-full rounded-lg border p-2"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="e.g. CSC"
            />
          </div>
          <Select label="Type" value={filters.type} options={TYPES}
            onChange={(v) => update({ type: v })} />
          <Select label="Institution" value={filters.institution_id} options={institutions}
            onChange={(v) => { setFacultyId(''); update({ institution_id: v, department_id: '' }) }} />
          <Select label="Faculty" value={facultyId} options={faculties} disabled={!filters.institution_id}
            onChange={(v) => { setFacultyId(v); update({ department_id: '' }) }} />
          <Select label="Department" value={filters.department_id} options={departments} disabled={!facultyId}
            onChange={(v) => update({ department_id: v })} />
          <div className="dash-actions">
            <button type="submit" className="dash-pri">Search</button>
            <button type="button" className="dash-btn"
              onClick={() => { setSearch(''); setFacultyId(''); update(EMPTY) }}>
              Clear
            </button>
          </div>
        </form>

        <div style={{ display: 'flex', flexDirection: 'column', gap: 12, marginTop: 16 }}>
          {error && (
            <p className="dash-msg err" role="alert">
              {error}{' '}
              <button type="button" className="dash-btn" onClick={() => setRetry((n) => n + 1)}>Retry</button>
            </p>
          )}
          {loading && <p>Loading...</p>}
          {!loading && !error && items.length === 0 && (
            <div className="dash-card dash-empty"><p>No resources found.</p></div>
          )}

          {!loading && items.map((r) => (
            <div key={r.id} className="dash-card">
              <h3>{r.course_code ? `${r.course_code}: ` : ''}{r.title}</h3>
              <p style={{ fontSize: 13, color: 'var(--mute)' }}>
                {[typeName(r.type), r.institution?.name, r.department?.name].filter(Boolean).join(' · ')}
              </p>
              <p style={{ fontSize: 12, color: 'var(--mute)' }}>
                Uploaded by {r.user?.name || 'Unknown'} · {r.download_count || 0} downloads
              </p>
              {selected?.id === r.id && (
                <p style={{ fontSize: 13, marginTop: 8 }}>
                  {selected.level ? `Level: ${selected.level}. ` : ''}
                  {selected.description || 'No description.'}
                </p>
              )}
              <div className="dash-actions" style={{ marginTop: 10 }}>
                <button type="button" className="dash-pri" disabled={busyId === r.id}
                  onClick={() => handleDownload(r.id)}>
                  {busyId === r.id ? 'Opening...' : 'Download'}
                </button>
                <button type="button" className="dash-btn" onClick={() => handleView(r.id)}>
                  {selected?.id === r.id ? 'Hide details' : 'Details'}
                </button>
              </div>
            </div>
          ))}

          {result?.last_page > 1 && (
            <div className="dash-actions">
              <button type="button" className="dash-btn" disabled={loading || result.current_page <= 1}
                onClick={() => update({ page: result.current_page - 1 })}>Previous</button>
              <span>Page {result.current_page} of {result.last_page}</span>
              <button type="button" className="dash-btn" disabled={loading || result.current_page >= result.last_page}
                onClick={() => update({ page: result.current_page + 1 })}>Next</button>
            </div>
          )}
        </div>
      </div>
    </div>
  )
}

function Select({ label, value, options, onChange, disabled = false }) {
  return (
    <div className="dash-field">
      <label>{label}</label>
      <select value={value} disabled={disabled} onChange={(e) => onChange(e.target.value)}>
        <option value="">All</option>
        {options.map((o) => (
          <option key={o.id} value={o.id}>{o.name}</option>
        ))}
      </select>
    </div>
  )
}
