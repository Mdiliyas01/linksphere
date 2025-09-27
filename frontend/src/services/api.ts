import axios from 'axios'

// Determine the correct API base URL based on environment
// const getApiBaseURL = () => {
//   // In production, use the full URL to the backend
//   // if (window.location.hostname === 'qr.dzyte.com') {
//   //   return '/backend'
//   // }
//   // For development and local production, use relative path
//    return 'https://qr.dzyte.com/backend'
// }

export const baseURL =''
export const api = axios.create({
  baseURL: 'https://qr.dzyte.com/backend',
  headers: {
    'Content-Type': 'application/json',
  },
})

// Request interceptor to add auth token
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    
    // Don't set Content-Type for FormData (let browser set it for file uploads)
    if (config.data instanceof FormData) {
      delete config.headers['Content-Type']
    }
    
    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

// Response interceptor to handle auth errors
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('token')
      window.location.href = '/login'
    }
    return Promise.reject(error)
  }
)

// Auth API methods
export const authAPI = {
  // Get current authenticated user
  me: () => api.get('/auth/me'),
}

// Profile API methods
export const profileAPI = {
  // Get user profile
  getProfile: () => api.get('/profile/get'),
  
  // Get user profile by ID (unified endpoint for persistence)
  getUserProfile: (userId: string) => api.get(`/users/${userId}/profile`),
  
  // Update complete user profile (unified endpoint for persistence)
  updateUserProfile: (userId: string, data: any) => api.put(`/users/${userId}/profile`, data),
  
  // Get user basic info (legacy endpoint)
  getUserBasicInfo: (userId: string) => api.get(`/users/${userId}/basic-info`),
  
  // Update user basic info (new endpoint for persistence)
  updateUserBasicInfo: (userId: string, data: any) => api.put(`/users/${userId}/basic-info`, data),
  
  // Update profile
  updateProfile: (data: any) => api.post('/profile/update', data),
  
  // Upload profile photo
  uploadPhoto: (formData: FormData) => api.post('/profile/upload-photo', formData),
  
  // Upload profile picture (new endpoint for persistence)
  uploadProfilePic: (userId: string, formData: FormData) => api.post(`/users/${userId}/upload-profile-pic`, formData),
  
  // Remove profile photo
  removePhoto: () => api.post('/profile/remove-photo'),
  
  // Generate QR code
  generateQRCode: () => api.get('/profile/qr-code'),
  
  // Generate QR code for specific user
  generateUserQRCode: (userId: string) => api.get(`/users/${userId}/qr`),
}

// Social Links API methods
export const socialLinksAPI = {
  // Get all social links
  getSocialLinks: () => api.get('/profile/social-links'),
  
  // Get user social links (new endpoint for persistence)
  getUserSocialLinks: (userId: string) => api.get(`/users/${userId}/links`),
  
  // Update user social links (new endpoint for persistence)
  updateUserSocialLinks: (userId: string, data: any) => api.put(`/users/${userId}/links`, data),
  
  // Add social link
  addSocialLink: (data: any) => api.post('/profile/social-links/add', data),
  
  // Update social link
  updateSocialLink: (data: any) => api.post('/profile/social-links/update', { ...data, _method: 'PUT' }),
  
  // Delete social link
  deleteSocialLink: (id: string) => api.post('/profile/social-links/delete', { id }),
  
  // Reorder social links
  reorderSocialLinks: (links: any[]) => api.post('/social-links/reorder', { links }),
}

// Partnerships API methods
export const partnershipsAPI = {
  // Get all partnerships
  getPartnerships: () => api.get('/profile/partnerships'),
  
  // Add partnership
  addPartnership: (data: any) => api.post('/profile/partnerships/add', data),
  
  // Update partnership
  updatePartnership: (data: any) => api.post('/profile/partnerships/update', { ...data, _method: 'PUT' }),
  
  // Delete partnership
  deletePartnership: (id: string) => api.post('/profile/partnerships/delete', { id }),
  
  // Toggle partnership status
  togglePartnershipStatus: (id: string) => api.post('/partnerships/toggle-status', { id }),
}

// Public Profile API methods
export const publicProfileAPI = {
  // Get public profile by username (new format)
  getPublicProfile: (username: string) => api.get(`/u/${username}`),
  
  // Get public profile by username (legacy format)
  getPublicProfileLegacy: (username: string) => api.get(`/public/profile/${username}`),
}
