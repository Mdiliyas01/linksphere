import React, { useState, useEffect } from 'react'
import { Calendar, Clock, User, Mail, Phone, FileText, Plus, Edit, Trash2, CheckCircle, XCircle, AlertCircle, Settings, ExternalLink } from 'lucide-react'
import { api } from '../services/api'

interface Booking {
  id: number
  client_name: string
  client_email: string
  client_phone: string
  meeting_type: string
  scheduled_date: string
  scheduled_time: string
  duration: number
  status: 'pending' | 'confirmed' | 'cancelled' | 'completed'
  notes: string
  created_at: string
}

interface Availability {
  day_of_week: number
  day_name: string
  is_available: boolean
  start_time: string
  end_time: string
  slot_duration: number
}

interface BookingStats {
  total_bookings: number
  confirmed_bookings: number
  pending_bookings: number
  cancelled_bookings: number
  upcoming_bookings: number
}

const Booking: React.FC = () => {
  const [activeTab, setActiveTab] = useState<'bookings' | 'availability' | 'calendly'>('bookings')
  const [bookings, setBookings] = useState<Booking[]>([])
  const [availability, setAvailability] = useState<Availability[]>([])
  const [stats, setStats] = useState<BookingStats | null>(null)
  const [loading, setLoading] = useState(true)
  const [showNewBookingModal, setShowNewBookingModal] = useState(false)
  const [showAvailabilityModal, setShowAvailabilityModal] = useState(false)
  const [selectedDate, setSelectedDate] = useState(new Date())
  const [availableSlots, setAvailableSlots] = useState<any[]>([])
  const [calendlyUrl, setCalendlyUrl] = useState('https://calendly.com/your-username')

  // New booking form state
  const [newBooking, setNewBooking] = useState({
    client_name: '',
    client_email: '',
    client_phone: '',
    meeting_type: '',
    scheduled_date: '',
    scheduled_time: '',
    duration: 30,
    notes: ''
  })

  // Availability form state
  const [availabilityForm, setAvailabilityForm] = useState<Availability[]>([])

  // Edit booking state
  const [editingBooking, setEditingBooking] = useState<Booking | null>(null)
  const [showEditModal, setShowEditModal] = useState(false)

  useEffect(() => {
    fetchBookings()
    fetchAvailability()
  }, [])

  // Debug availability state changes
  useEffect(() => {
    console.log('Availability state changed:', availability)
  }, [availability])

  // Debug availabilityForm state changes
  useEffect(() => {
    console.log('AvailabilityForm state changed:', availabilityForm)
  }, [availabilityForm])

  const fetchBookings = async () => {
    try {
      setLoading(true)
      console.log('Fetching bookings...')

      const response = await api.get('/bookings')

      if (response.data.status === 'success') {
        setBookings(response.data.data.bookings)
        setStats(response.data.data.stats)
      } else {
        console.error('Failed to fetch bookings')
      }
    } catch (error) {
      console.error('Error fetching bookings:', error)
    } finally {
      setLoading(false)
    }
  }

  const fetchAvailability = async () => {
    try {
      console.log('Fetching availability...')

      console.log('Making request to availability endpoint...')
      const response = await api.get('/bookings/availability')

      console.log('Availability response status:', response.status)
      console.log('Availability response data:', response.data)

      if (response.data.status === 'success') {
        const data = response.data.data
        console.log('Availability data received:', data)
        
        // Ensure data is an array and has the expected structure
        if (Array.isArray(data) && data.length > 0) {
          setAvailability(data)
          setAvailabilityForm(data)
        } else {
          console.error('Availability data is not in expected format:', data)
          // Set empty array as fallback
          setAvailability([])
          setAvailabilityForm([])
        }
      } else {
        console.error('Availability fetch failed:', response.data)
        // Set empty array as fallback
        setAvailability([])
        setAvailabilityForm([])
      }
    } catch (error) {
      console.error('Error fetching availability:', error)
      // Set empty array as fallback
      setAvailability([])
      setAvailabilityForm([])
    }
  }

  const fetchAvailableSlots = async (date: string) => {
    try {
      const response = await api.get(`/bookings/available-slots?date=${date}`)

      if (response.data.status === 'success') {
        const data = response.data.data.slots
        setAvailableSlots(data)
      }
    } catch (error) {
      console.error('Error fetching available slots:', error)
    }
  }

  const handleCreateBooking = async () => {
    try {
      // Debug: Log what we're sending
      console.log('Sending booking data:', newBooking)

      const response = await api.post('/bookings', newBooking)

      if (response.data.status === 'success') {
        const data = response.data.data
        console.log('Success response:', data)
        alert('Booking created successfully!')
        setShowNewBookingModal(false)
        setNewBooking({
          client_name: '',
          client_email: '',
          client_phone: '',
          meeting_type: '',
          scheduled_date: '',
          scheduled_time: '',
          duration: 30,
          notes: ''
        })
        fetchBookings()
      } else {
        console.log('Error response:', response.data)
        alert(`Failed to create booking: ${response.data.error}`)
      }
    } catch (error) {
      console.error('Error creating booking:', error)
      alert('Failed to create booking')
    }
  }

  const handleUpdateAvailability = async () => {
    try {
      // Ensure availabilityForm is an array
      if (!Array.isArray(availabilityForm) || availabilityForm.length === 0) {
        alert('No availability data to update')
        return
      }

      const response = await api.post('/bookings/update-availability', { schedule: availabilityForm })

      if (response.data.status === 'success') {
        alert('Availability updated successfully!')
        setShowAvailabilityModal(false)
        fetchAvailability()
      } else {
        alert(`Failed to update availability: ${response.data.error}`)
      }
    } catch (error) {
      console.error('Error updating availability:', error)
      alert('Failed to update availability')
    }
  }

  const handleStatusUpdate = async (bookingId: number, newStatus: string) => {
    try {
      // Debug: Check if token exists
      const token = localStorage.getItem('token')
      console.log('Status update - Token exists:', !!token)
      console.log('Status update - Token preview:', token ? token.substring(0, 20) + '...' : 'No token')
      
      // Use PUT method for updating booking status
      const response = await api.put(`/bookings/${bookingId}`, { status: newStatus })

      if (response.data.status === 'success') {
        // Update the specific booking in the local state instead of refetching all
        setBookings(prevBookings => 
          prevBookings.map(booking => 
            booking.id === bookingId 
              ? { ...booking, status: newStatus as 'pending' | 'confirmed' | 'cancelled' | 'completed' }
              : booking
          )
        )
        alert('Booking status updated successfully!')
      } else {
        alert(`Failed to update booking status: ${response.data.error || 'Unknown error'}`)
      }
    } catch (error: any) {
      console.error('Error updating booking status:', error)
      console.error('Error response:', error.response?.data)
      console.error('Error status:', error.response?.status)
      
      // Check if it's an authentication error
      if (error.response?.status === 401) {
        alert('Authentication failed. Please log in again.')
        window.location.href = '/login'
      } else {
        alert(`Failed to update booking status: ${error.response?.data?.error || error.message || 'Unknown error'}`)
      }
    }
  }

  const handleDeleteBooking = async (bookingId: number) => {
    if (!confirm('Are you sure you want to delete this booking?')) return

    try {
      // Debug: Check if token exists
      const token = localStorage.getItem('token')
      console.log('Delete booking - Token exists:', !!token)
      console.log('Delete booking - Token preview:', token ? token.substring(0, 20) + '...' : 'No token')
      
      // Use DELETE method for deleting booking
      const response = await api.delete(`/bookings/${bookingId}`)

      if (response.data.status === 'success') {
        // Remove the booking from local state instead of refetching all
        setBookings(prevBookings => 
          prevBookings.filter(booking => booking.id !== bookingId)
        )
        alert('Booking deleted successfully!')
      } else {
        alert(`Failed to delete booking: ${response.data.error || 'Unknown error'}`)
      }
    } catch (error: any) {
      console.error('Error deleting booking:', error)
      console.error('Error response:', error.response?.data)
      console.error('Error status:', error.response?.status)
      
      // Check if it's an authentication error
      if (error.response?.status === 401) {
        alert('Authentication failed. Please log in again.')
        // Redirect to login or refresh token
        window.location.href = '/login'
      } else {
        alert(`Failed to delete booking: ${error.response?.data?.error || error.message || 'Unknown error'}`)
      }
    }
  }

  // Handle edit booking - open modal with booking data
  const handleEditBooking = (booking: Booking) => {
    setEditingBooking(booking)
    setShowEditModal(true)
  }

  // Handle save edited booking
  const handleSaveEditBooking = async () => {
    if (!editingBooking) return

    try {
      const response = await api.put(`/bookings/${editingBooking.id}`, {
        client_name: editingBooking.client_name,
        client_email: editingBooking.client_email,
        client_phone: editingBooking.client_phone,
        meeting_type: editingBooking.meeting_type,
        scheduled_date: editingBooking.scheduled_date,
        scheduled_time: editingBooking.scheduled_time,
        duration: editingBooking.duration,
        notes: editingBooking.notes
      })

      if (response.data.status === 'success') {
        // Update the specific booking in local state
        setBookings(prevBookings => 
          prevBookings.map(booking => 
            booking.id === editingBooking.id 
              ? { ...editingBooking }
              : booking
          )
        )
        setShowEditModal(false)
        setEditingBooking(null)
        alert('Booking updated successfully!')
      } else {
        alert(`Failed to update booking: ${response.data.error || 'Unknown error'}`)
      }
    } catch (error: any) {
      console.error('Error updating booking:', error)
      alert(`Failed to update booking: ${error.response?.data?.error || error.message || 'Unknown error'}`)
    }
  }

  const getStatusColor = (status: string) => {
    switch (status) {
      case 'confirmed': return 'text-green-600 bg-green-100'
      case 'pending': return 'text-yellow-600 bg-yellow-100'
      case 'cancelled': return 'text-red-600 bg-red-100'
      case 'completed': return 'text-blue-600 bg-blue-100'
      default: return 'text-gray-600 bg-gray-100'
    }
  }

  const getStatusIcon = (status: string) => {
    switch (status) {
      case 'confirmed': return <CheckCircle className="w-4 h-4" />
      case 'pending': return <AlertCircle className="w-4 h-4" />
      case 'cancelled': return <XCircle className="w-4 h-4" />
      case 'completed': return <CheckCircle className="w-4 h-4" />
      default: return <AlertCircle className="w-4 h-4" />
    }
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
          <div>
            <h1 className="text-2xl font-bold text-gray-900">Booking & Appointments</h1>
            <p className="text-gray-600">Manage your schedule and client bookings</p>
          </div>
          <div className="flex flex-col sm:flex-row items-start sm:items-center space-y-3 sm:space-y-0 sm:space-x-3">
            <button
              onClick={() => setShowNewBookingModal(true)}
              className="btn-primary inline-flex items-center w-full sm:w-auto justify-center"
            >
              <Plus className="w-4 h-4 mr-2" />
              New Booking
            </button>
            <button
              onClick={() => setShowAvailabilityModal(true)}
              className="btn-outline inline-flex items-center w-full sm:w-auto justify-center"
            >
              <Settings className="w-4 h-4 mr-2" />
              Availability
            </button>
          </div>
        </div>
      </div>

      {/* Stats */}
      {stats && (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-6">
          <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div className="flex items-center">
              <div className="p-2 bg-blue-100 rounded-lg">
                <Calendar className="w-6 h-6 text-blue-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Total Bookings</p>
                <p className="text-2xl font-bold text-gray-900">{stats.total_bookings}</p>
              </div>
            </div>
          </div>
          
          <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div className="flex items-center">
              <div className="p-2 bg-green-100 rounded-lg">
                <CheckCircle className="w-6 h-6 text-green-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Confirmed</p>
                <p className="text-2xl font-bold text-gray-900">{stats.confirmed_bookings}</p>
              </div>
            </div>
          </div>
          
          <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div className="flex items-center">
              <div className="p-2 bg-yellow-100 rounded-lg">
                <AlertCircle className="w-6 h-6 text-yellow-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Pending</p>
                <p className="text-2xl font-bold text-gray-900">{stats.pending_bookings}</p>
              </div>
            </div>
          </div>
          
          <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div className="flex items-center">
              <div className="p-2 bg-red-100 rounded-lg">
                <XCircle className="w-6 h-6 text-red-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Cancelled</p>
                <p className="text-2xl font-bold text-gray-900">{stats.cancelled_bookings}</p>
              </div>
            </div>
          </div>
          
          <div className="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <div className="flex items-center">
              <div className="p-2 bg-purple-100 rounded-lg">
                <Clock className="w-6 h-6 text-purple-600" />
              </div>
              <div className="ml-4">
                <p className="text-sm font-medium text-gray-600">Upcoming</p>
                <p className="text-2xl font-bold text-gray-900">{stats.upcoming_bookings}</p>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Tabs */}
      <div className="bg-white rounded-lg shadow-sm border border-gray-200">
        <div className="border-b border-gray-200">
          <nav className="flex space-x-8 px-6">
            <button
              onClick={() => setActiveTab('bookings')}
              className={`py-4 px-1 border-b-2 font-medium text-sm ${
                activeTab === 'bookings'
                  ? 'border-primary-500 text-primary-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              }`}
            >
              Bookings
            </button>
            <button
              onClick={() => setActiveTab('availability')}
              className={`py-4 px-1 border-b-2 font-medium text-sm ${
                activeTab === 'availability'
                  ? 'border-primary-500 text-primary-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              }`}
            >
              Availability
            </button>
            <button
              onClick={() => setActiveTab('calendly')}
              className={`py-4 px-1 border-b-2 font-medium text-sm ${
                activeTab === 'calendly'
                  ? 'border-primary-500 text-primary-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
              }`}
            >
              Calendly Integration
            </button>
          </nav>
        </div>

        <div className="p-6">
          {/* Bookings Tab */}
          {activeTab === 'bookings' && (
            <div className="space-y-6">
              {loading ? (
                <div className="text-center py-8">
                  <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600 mx-auto mb-4"></div>
                  <p className="text-gray-500">Loading bookings...</p>
                </div>
              ) : bookings.length > 0 ? (
                <div className="space-y-4">
                  {bookings.map((booking) => (
                    <div key={booking.id} className="border border-gray-200 rounded-lg p-6">
                      <div className="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-4 lg:space-y-0">
                        <div className="flex-1">
                          <div className="flex items-center space-x-3 mb-3">
                            <span className={`px-3 py-1 rounded-full text-xs font-medium ${getStatusColor(booking.status)}`}>
                              <span className="flex items-center space-x-1">
                                {getStatusIcon(booking.status)}
                                <span className="capitalize">{booking.status}</span>
                              </span>
                            </span>
                            <span className="text-sm text-gray-500">
                              {new Date(booking.scheduled_date).toLocaleDateString()} at {new Date(`2000-01-01T${booking.scheduled_time}`).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                            </span>
                          </div>
                          
                          <h3 className="text-lg font-medium text-gray-900 mb-2">{booking.meeting_type}</h3>
                          
                          <div className="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-gray-600">
                            <div className="flex items-center space-x-2">
                              <User className="w-4 h-4" />
                              <span>{booking.client_name}</span>
                            </div>
                            <div className="flex items-center space-x-2">
                              <Mail className="w-4 h-4" />
                              <span>{booking.client_email}</span>
                            </div>
                            {booking.client_phone && (
                              <div className="flex items-center space-x-2">
                                <Phone className="w-4 h-4" />
                                <span>{booking.client_phone}</span>
                              </div>
                            )}
                            <div className="flex items-center space-x-2">
                              <Clock className="w-4 h-4" />
                              <span>{booking.duration} minutes</span>
                            </div>
                          </div>
                          
                          {booking.notes && (
                            <div className="mt-3 p-3 bg-gray-50 rounded-lg">
                              <div className="flex items-center space-x-2 mb-2">
                                <FileText className="w-4 h-4 text-gray-500" />
                                <span className="text-sm font-medium text-gray-700">Notes</span>
                              </div>
                              <p className="text-sm text-gray-600">{booking.notes}</p>
                            </div>
                          )}
                        </div>
                        
                        <div className="flex flex-col sm:flex-row space-y-2 sm:space-y-0 sm:space-x-2">
                          {booking.status === 'pending' && (
                            <>
                              <button
                                onClick={() => handleStatusUpdate(booking.id, 'confirmed')}
                                className="btn-primary text-sm px-3 py-2"
                              >
                                Confirm
                              </button>
                              <button
                                onClick={() => handleStatusUpdate(booking.id, 'cancelled')}
                                className="btn-outline text-sm px-3 py-2"
                              >
                                Cancel
                              </button>
                            </>
                          )}
                          <button
                            onClick={() => handleEditBooking(booking)}
                            className="btn-outline text-sm px-3 py-2"
                          >
                            <Edit className="w-4 h-4 mr-1" />
                            Edit
                          </button>
                          <button
                            onClick={() => handleDeleteBooking(booking.id)}
                            className="btn-outline text-sm px-3 py-2 text-red-600 border-red-200 hover:bg-red-50"
                          >
                            <Trash2 className="w-4 h-4 mr-1" />
                            Delete
                          </button>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              ) : (
                <div className="text-center py-8">
                  <Calendar className="w-12 h-12 mx-auto mb-4 text-gray-300" />
                  <h3 className="text-lg font-medium text-gray-900 mb-2">No bookings yet</h3>
                  <p className="text-gray-500 mb-4">Get started by creating your first booking or setting up your availability.</p>
                  <button
                    onClick={() => setShowNewBookingModal(true)}
                    className="btn-primary"
                  >
                    <Plus className="w-4 h-4 mr-2" />
                    Create First Booking
                  </button>
                </div>
              )}
            </div>
          )}

          {/* Availability Tab */}
          {activeTab === 'availability' && (
            <div className="space-y-6">
              {Array.isArray(availability) && availability.length === 0 ? (
                <div className="text-center py-8">
                  <Clock className="w-12 h-12 mx-auto mb-4 text-gray-300" />
                  <h3 className="text-lg font-medium text-gray-900 mb-2">Loading availability...</h3>
                  <p className="text-gray-500 mb-4">Setting up your weekly schedule.</p>
                  <button
                    onClick={fetchAvailability}
                    className="btn-primary"
                  >
                    Refresh Availability
                  </button>
                </div>
              ) : Array.isArray(availability) && availability.length > 0 ? (
                <>
                  <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-7 gap-4">
                    {availability.map((day) => (
                      <div key={day.day_of_week} className="border border-gray-200 rounded-lg p-4">
                        <div className="text-center">
                          <h3 className="font-medium text-gray-900 mb-2">{day.day_name}</h3>
                          <div className="space-y-2">
                            <div className="flex items-center justify-center">
                              <input
                                type="checkbox"
                                checked={day.is_available}
                                onChange={(e) => {
                                  if (Array.isArray(availabilityForm)) {
                                    const updated = availabilityForm.map(d => 
                                      d.day_of_week === day.day_of_week 
                                        ? { ...d, is_available: e.target.checked }
                                        : d
                                    )
                                    setAvailabilityForm(updated)
                                  }
                                }}
                                className="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                              />
                              <span className="ml-2 text-sm text-gray-600">Available</span>
                            </div>
                            
                            {day.is_available && (
                              <>
                                <div>
                                  <label className="block text-xs text-gray-500 mb-1">Start Time</label>
                                  <input
                                    type="time"
                                    value={day.start_time}
                                    onChange={(e) => {
                                      if (Array.isArray(availabilityForm)) {
                                        const updated = availabilityForm.map(d => 
                                          d.day_of_week === day.day_of_week 
                                            ? { ...d, start_time: e.target.value }
                                            : d
                                        )
                                        setAvailabilityForm(updated)
                                      }
                                    }}
                                    className="w-full text-sm border border-gray-300 rounded px-2 py-1"
                                  />
                                </div>
                                
                                <div>
                                  <label className="block text-xs text-gray-500 mb-1">End Time</label>
                                  <input
                                    type="time"
                                    value={day.end_time}
                                    onChange={(e) => {
                                      if (Array.isArray(availabilityForm)) {
                                        const updated = availabilityForm.map(d => 
                                          d.day_of_week === day.day_of_week 
                                            ? { ...d, end_time: e.target.value }
                                            : d
                                        )
                                        setAvailabilityForm(updated)
                                      }
                                    }}
                                    className="w-full text-sm border border-gray-300 rounded px-2 py-1"
                                  />
                                </div>
                                
                                <div>
                                  <label className="block text-xs text-gray-500 mb-1">Slot Duration (min)</label>
                                  <select
                                    value={day.slot_duration}
                                    onChange={(e) => {
                                      if (Array.isArray(availabilityForm)) {
                                        const updated = availabilityForm.map(d => 
                                          d.day_of_week === day.day_of_week 
                                            ? { ...d, slot_duration: parseInt(e.target.value) }
                                            : d
                                        )
                                        setAvailabilityForm(updated)
                                      }
                                    }}
                                    className="w-full text-sm border border-gray-300 rounded px-2 py-1"
                                  >
                                    <option value={15}>15 minutes</option>
                                    <option value={30}>30 minutes</option>
                                    <option value={45}>45 minutes</option>
                                    <option value={60}>1 hour</option>
                                  </select>
                                </div>
                              </>
                            )}
                          </div>
                        </div>
                      </div>
                    ))}
                  </div>
                  
                  <div className="flex justify-end">
                    <button
                      onClick={handleUpdateAvailability}
                      className="btn-primary"
                    >
                      Save Availability
                    </button>
                  </div>
                </>
              ) : (
                <div className="text-center py-8">
                  <Clock className="w-12 h-12 mx-auto mb-4 text-gray-300" />
                  <h3 className="text-lg font-medium text-gray-900 mb-2">No availability data available.</h3>
                  <p className="text-gray-500 mb-4">Please ensure your availability is set up correctly.</p>
                  <button
                    onClick={fetchAvailability}
                    className="btn-primary"
                  >
                    Refresh Availability
                  </button>
                </div>
              )}
            </div>
          )}

          {/* Calendly Tab */}
          {activeTab === 'calendly' && (
            <div className="space-y-6">
              <div className="bg-blue-50 border border-blue-200 rounded-lg p-6">
                <div className="flex items-start space-x-3">
                  <div className="p-2 bg-blue-100 rounded-lg">
                    <ExternalLink className="w-6 h-6 text-blue-600" />
                  </div>
                  <div className="flex-1">
                    <h3 className="text-lg font-medium text-blue-900 mb-2">Calendly Integration</h3>
                    <p className="text-blue-700 mb-4">
                      Embed your Calendly scheduling page to allow clients to book appointments directly. 
                      All bookings will be automatically synced to your dashboard.
                    </p>
                    
                    <div className="space-y-4">
                      <div>
                        <label className="block text-sm font-medium text-blue-900 mb-2">Your Calendly URL</label>
                        <div className="flex space-x-2">
                          <input
                            type="url"
                            value={calendlyUrl}
                            onChange={(e) => setCalendlyUrl(e.target.value)}
                            placeholder="https://calendly.com/your-username"
                            className="flex-1 input-field"
                          />
                          <button className="btn-primary whitespace-nowrap">
                            Save URL
                          </button>
                        </div>
                      </div>
                      
                      <div className="bg-white rounded-lg p-4">
                        <h4 className="font-medium text-blue-900 mb-2">Preview</h4>
                        <div className="bg-gray-100 rounded-lg p-8 text-center">
                          <p className="text-gray-500 mb-2">Calendly Widget Preview</p>
                          <p className="text-sm text-gray-400">
                            Your Calendly scheduling page will be embedded here
                          </p>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
              
              <div className="bg-gray-50 border border-gray-200 rounded-lg p-6">
                <h3 className="text-lg font-medium text-gray-900 mb-4">Integration Benefits</h3>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div className="flex items-start space-x-3">
                    <div className="p-2 bg-green-100 rounded-lg">
                      <CheckCircle className="w-5 h-5 text-green-600" />
                    </div>
                    <div>
                      <h4 className="font-medium text-gray-900">Automatic Sync</h4>
                      <p className="text-sm text-gray-600">All Calendly bookings automatically appear in your dashboard</p>
                    </div>
                  </div>
                  
                  <div className="flex items-start space-x-3">
                    <div className="p-2 bg-green-100 rounded-lg">
                      <CheckCircle className="w-5 h-5 text-green-600" />
                    </div>
                    <div>
                      <h4 className="font-medium text-gray-900">Email Notifications</h4>
                      <p className="text-sm text-gray-600">Automatic confirmation emails for both you and your clients</p>
                    </div>
                  </div>
                  
                  <div className="flex items-start space-x-3">
                    <div className="p-2 bg-green-100 rounded-lg">
                      <CheckCircle className="w-5 h-5 text-green-600" />
                    </div>
                    <div>
                      <h4 className="font-medium text-gray-900">Conflict Prevention</h4>
                      <p className="text-sm text-gray-600">Avoid double bookings with real-time availability sync</p>
                    </div>
                  </div>
                  
                  <div className="flex items-start space-x-3">
                    <div className="p-2 bg-green-100 rounded-lg">
                      <CheckCircle className="w-5 h-5 text-green-600" />
                    </div>
                    <div>
                      <h4 className="font-medium text-gray-900">Professional Appearance</h4>
                      <p className="text-sm text-gray-600">Seamless integration maintains your brand consistency</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          )}
        </div>
      </div>

      {/* New Booking Modal */}
      {showNewBookingModal && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
          <div className="bg-white rounded-lg p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <h3 className="text-lg font-medium text-gray-900 mb-4">Create New Booking</h3>
            
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Client Name *</label>
                <input
                  type="text"
                  value={newBooking.client_name}
                  onChange={(e) => setNewBooking({ ...newBooking, client_name: e.target.value })}
                  className="input-field w-full"
                  placeholder="Enter client name"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Client Email *</label>
                <input
                  type="email"
                  value={newBooking.client_email}
                  onChange={(e) => setNewBooking({ ...newBooking, client_email: e.target.value })}
                  className="input-field w-full"
                  placeholder="Enter client email"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Client Phone</label>
                <input
                  type="tel"
                  value={newBooking.client_phone}
                  onChange={(e) => setNewBooking({ ...newBooking, client_phone: e.target.value })}
                  className="input-field w-full"
                  placeholder="Enter client phone"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Meeting Type *</label>
                <input
                  type="text"
                  value={newBooking.meeting_type}
                  onChange={(e) => setNewBooking({ ...newBooking, meeting_type: e.target.value })}
                  className="input-field w-full"
                  placeholder="e.g., Consultation, Project Discussion"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Date *</label>
                <input
                  type="date"
                  value={newBooking.scheduled_date}
                  onChange={(e) => setNewBooking({ ...newBooking, scheduled_date: e.target.value })}
                  className="input-field w-full"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Time *</label>
                <input
                  type="time"
                  value={newBooking.scheduled_time}
                  onChange={(e) => setNewBooking({ ...newBooking, scheduled_time: e.target.value })}
                  className="input-field w-full"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Duration (minutes)</label>
                <select
                  value={newBooking.duration}
                  onChange={(e) => setNewBooking({ ...newBooking, duration: parseInt(e.target.value) })}
                  className="input-field w-full"
                >
                  <option value={15}>15 minutes</option>
                  <option value={30}>30 minutes</option>
                  <option value={45}>45 minutes</option>
                  <option value={60}>1 hour</option>
                  <option value={90}>1.5 hours</option>
                  <option value={120}>2 hours</option>
                </select>
              </div>
            </div>
            
            <div className="mt-4">
              <label className="block text-sm font-medium text-gray-700 mb-1">Notes</label>
              <textarea
                value={newBooking.notes}
                onChange={(e) => setNewBooking({ ...newBooking, notes: e.target.value })}
                rows={3}
                className="input-field w-full"
                placeholder="Any additional notes about the meeting..."
              />
            </div>
            
            <div className="flex space-x-3 mt-6">
              <button
                onClick={() => setShowNewBookingModal(false)}
                className="btn-outline flex-1"
              >
                Cancel
              </button>
              <button
                onClick={handleCreateBooking}
                disabled={!newBooking.client_name || !newBooking.client_email || !newBooking.meeting_type || !newBooking.scheduled_date || !newBooking.scheduled_time}
                className="btn-primary flex-1"
              >
                Create Booking
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Edit Booking Modal */}
      {showEditModal && editingBooking && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
          <div className="bg-white rounded-lg p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <h3 className="text-lg font-medium text-gray-900 mb-4">Edit Booking</h3>
            
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Client Name</label>
                <input
                  type="text"
                  value={editingBooking.client_name}
                  onChange={(e) => setEditingBooking({...editingBooking, client_name: e.target.value})}
                  className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Client Email</label>
                <input
                  type="email"
                  value={editingBooking.client_email}
                  onChange={(e) => setEditingBooking({...editingBooking, client_email: e.target.value})}
                  className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Client Phone</label>
                <input
                  type="tel"
                  value={editingBooking.client_phone}
                  onChange={(e) => setEditingBooking({...editingBooking, client_phone: e.target.value})}
                  className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Meeting Type</label>
                <select
                  value={editingBooking.meeting_type}
                  onChange={(e) => setEditingBooking({...editingBooking, meeting_type: e.target.value})}
                  className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                >
                  <option value="">Select meeting type</option>
                  <option value="consultation">Consultation</option>
                  <option value="interview">Interview</option>
                  <option value="meeting">Meeting</option>
                  <option value="call">Phone Call</option>
                  <option value="video">Video Call</option>
                </select>
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Date</label>
                <input
                  type="date"
                  value={editingBooking.scheduled_date}
                  onChange={(e) => setEditingBooking({...editingBooking, scheduled_date: e.target.value})}
                  className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Time</label>
                <input
                  type="time"
                  value={editingBooking.scheduled_time}
                  onChange={(e) => setEditingBooking({...editingBooking, scheduled_time: e.target.value})}
                  className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Duration (minutes)</label>
                <input
                  type="number"
                  value={editingBooking.duration}
                  onChange={(e) => setEditingBooking({...editingBooking, duration: parseInt(e.target.value)})}
                  className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                />
              </div>
            </div>
            
            <div className="mt-4">
              <label className="block text-sm font-medium text-gray-700 mb-1">Notes</label>
              <textarea
                value={editingBooking.notes}
                onChange={(e) => setEditingBooking({...editingBooking, notes: e.target.value})}
                rows={3}
                className="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                placeholder="Additional notes..."
              />
            </div>
            
            <div className="flex space-x-3 mt-6">
              <button
                onClick={() => {
                  setShowEditModal(false)
                  setEditingBooking(null)
                }}
                className="btn-outline flex-1"
              >
                Cancel
              </button>
              <button
                onClick={handleSaveEditBooking}
                disabled={!editingBooking.client_name || !editingBooking.client_email || !editingBooking.meeting_type || !editingBooking.scheduled_date || !editingBooking.scheduled_time}
                className="btn-primary flex-1"
              >
                Save Changes
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Availability Modal */}
      {showAvailabilityModal && (
        <div className="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 z-50">
          <div className="bg-white rounded-lg p-6 w-full max-w-4xl max-h-[90vh] overflow-y-auto">
            <h3 className="text-lg font-medium text-gray-900 mb-4">Manage Availability</h3>
            
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-7 gap-4 mb-6">
              {availabilityForm.map((day) => (
                <div key={day.day_of_week} className="border border-gray-200 rounded-lg p-4">
                  <div className="text-center">
                    <h3 className="font-medium text-gray-900 mb-3">{day.day_name}</h3>
                    <div className="space-y-3">
                      <div className="flex items-center justify-center">
                        <input
                          type="checkbox"
                          checked={day.is_available}
                          onChange={(e) => {
                            if (Array.isArray(availabilityForm)) {
                              const updated = availabilityForm.map(d => 
                                d.day_of_week === day.day_of_week 
                                  ? { ...d, is_available: e.target.checked }
                                  : d
                              )
                              setAvailabilityForm(updated)
                            }
                          }}
                          className="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                        />
                        <span className="ml-2 text-sm text-gray-600">Available</span>
                      </div>
                      
                      {day.is_available && (
                        <>
                          <div>
                            <label className="block text-xs text-gray-500 mb-1">Start Time</label>
                            <input
                              type="time"
                              value={day.start_time}
                              onChange={(e) => {
                                if (Array.isArray(availabilityForm)) {
                                  const updated = availabilityForm.map(d => 
                                    d.day_of_week === day.day_of_week 
                                      ? { ...d, start_time: e.target.value }
                                      : d
                                  )
                                  setAvailabilityForm(updated)
                                }
                              }}
                              className="w-full text-sm border border-gray-300 rounded px-2 py-1"
                            />
                          </div>
                          
                          <div>
                            <label className="block text-xs text-gray-500 mb-1">End Time</label>
                            <input
                              type="time"
                              value={day.end_time}
                              onChange={(e) => {
                                if (Array.isArray(availabilityForm)) {
                                  const updated = availabilityForm.map(d => 
                                    d.day_of_week === day.day_of_week 
                                      ? { ...d, end_time: e.target.value }
                                      : d
                                  )
                                  setAvailabilityForm(updated)
                                }
                              }}
                              className="w-full text-sm border border-gray-300 rounded px-2 py-1"
                            />
                          </div>
                          
                          <div>
                            <label className="block text-xs text-gray-500 mb-1">Slot Duration</label>
                            <select
                              value={day.slot_duration}
                              onChange={(e) => {
                                if (Array.isArray(availabilityForm)) {
                                  const updated = availabilityForm.map(d => 
                                    d.day_of_week === day.day_of_week 
                                      ? { ...d, slot_duration: parseInt(e.target.value) }
                                      : d
                                  )
                                  setAvailabilityForm(updated)
                                }
                              }}
                              className="w-full text-sm border border-gray-300 rounded px-2 py-1"
                            >
                              <option value={15}>15 min</option>
                              <option value={30}>30 min</option>
                              <option value={45}>45 min</option>
                              <option value={60}>1 hour</option>
                            </select>
                          </div>
                        </>
                      )}
                    </div>
                  </div>
                </div>
              ))}
            </div>
            
            <div className="flex justify-end space-x-3">
              <button
                onClick={() => setShowAvailabilityModal(false)}
                className="btn-outline"
              >
                Cancel
              </button>
              <button
                onClick={handleUpdateAvailability}
                className="btn-primary"
              >
                Save Changes
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}

export default Booking
