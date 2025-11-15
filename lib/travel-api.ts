const API_BASE = process.env.NEXT_PUBLIC_API_URL || "http://localhost:3000/api"
const PHP_API_BASE = process.env.NEXT_PUBLIC_PHP_API_URL || "http://your-domain.com/api"

export interface TripOffer {
  id: number
  title: string
  destination: string
  description: string
  price: number
  originalPrice?: number
  duration: number
  startDate: string
  endDate: string
  image: string
  rating: number
  reviews: number
  includes: string[]
  itinerary: { day: number; title: string; description: string }[]
  maxParticipants: number
  currentBookings: number
  availableSpots: number
  location: "tangier" | "tetouan"
  status: "active" | "inactive"
  createdAt: string
  highlights?: string[]
  accommodation?: string
  accommodationDetails?: string
  practicalInfo?: {
    bestTime?: string
    whatToBring?: string[]
    language?: string
    currency?: string
    visa?: string
  }
  photos?: string[]
}

export interface Booking {
  id: number
  tripId: number
  tripTitle: string
  fullName: string
  email: string
  phone: string
  guests: number
  startDate: string
  totalPrice: number
  status: "pending" | "confirmed"
  createdAt: string
}

export interface Message {
  id: number
  fullName: string
  email: string
  phone: string
  subject: string
  message: string
  status: "unread" | "read"
  createdAt: string
}

export interface GalleryImage {
  id: string
  url: string
  tripName: string
  description: string
  uploadedAt: string
}

export const tripAPI = {
  // TRIPS ENDPOINTS
  getTrips: async () => {
    try {
      const response = await fetch(`${PHP_API_BASE}/trips.php?action=all`)
      if (!response.ok) throw new Error('Failed to fetch trips')
      return await response.json()
    } catch (error) {
      console.error("Error fetching trips:", error)
      return []
    }
  },

  getTripsByLocation: async (location: "tangier" | "tetouan") => {
    try {
      const trips = await tripAPI.getTrips()
      return trips.filter((trip: TripOffer) => trip.location === location)
    } catch (error) {
      console.error("Error fetching trips by location:", error)
      return []
    }
  },

  getTripById: async (id: number) => {
    try {
      const response = await fetch(`${PHP_API_BASE}/trips.php?action=single&id=${id}`)
      if (!response.ok) throw new Error('Failed to fetch trip')
      return await response.json()
    } catch (error) {
      console.error("Error fetching trip:", error)
      return null
    }
  },

  createTrip: async (tripData: any) => {
    try {
      const response = await fetch(`${PHP_API_BASE}/trips.php`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify(tripData),
      })
      if (!response.ok) throw new Error('Failed to create trip')
      return await response.json()
    } catch (error) {
      console.error("Error creating trip:", error)
      throw error
    }
  },

  updateTrip: async (id: number, tripData: any) => {
    try {
      const response = await fetch(`${PHP_API_BASE}/trips.php`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ ...tripData, id }),
      })
      if (!response.ok) throw new Error('Failed to update trip')
      return await response.json()
    } catch (error) {
      console.error("Error updating trip:", error)
      throw error
    }
  },

  deleteTrip: async (id: number) => {
    try {
      const response = await fetch(`${PHP_API_BASE}/trips.php`, {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id }),
      })
      if (!response.ok) throw new Error('Failed to delete trip')
      return await response.json()
    } catch (error) {
      console.error("Error deleting trip:", error)
      throw error
    }
  },

  // BOOKINGS ENDPOINTS
  getBookings: async () => {
    try {
      const response = await fetch(`${PHP_API_BASE}/bookings.php`)
      if (!response.ok) throw new Error('Failed to fetch bookings')
      return await response.json()
    } catch (error) {
      console.error("Error fetching bookings:", error)
      return []
    }
  },

  createBooking: async (bookingData: Omit<Booking, "id" | "createdAt">) => {
    try {
      const response = await fetch(`${PHP_API_BASE}/bookings.php`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify(bookingData),
      })
      if (!response.ok) throw new Error('Failed to create booking')
      return await response.json()
    } catch (error) {
      console.error("Error creating booking:", error)
      throw error
    }
  },

  updateBookingStatus: async (id: number, status: "pending" | "confirmed") => {
    try {
      const response = await fetch(`${PHP_API_BASE}/bookings.php`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id, status }),
      })
      if (!response.ok) throw new Error('Failed to update booking')
      return await response.json()
    } catch (error) {
      console.error("Error updating booking:", error)
      throw error
    }
  },

  deleteBooking: async (id: number) => {
    try {
      const response = await fetch(`${PHP_API_BASE}/bookings.php`, {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id }),
      })
      if (!response.ok) throw new Error('Failed to delete booking')
      return await response.json()
    } catch (error) {
      console.error("Error deleting booking:", error)
      throw error
    }
  },

  // MESSAGES ENDPOINTS
  getMessages: async () => {
    try {
      const response = await fetch(`${PHP_API_BASE}/messages.php`)
      if (!response.ok) throw new Error('Failed to fetch messages')
      return await response.json()
    } catch (error) {
      console.error("Error fetching messages:", error)
      return []
    }
  },

  createMessage: async (messageData: Omit<Message, "id" | "createdAt" | "status">) => {
    try {
      const response = await fetch(`${PHP_API_BASE}/messages.php`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify(messageData),
      })
      if (!response.ok) throw new Error('Failed to send message')
      return await response.json()
    } catch (error) {
      console.error("Error sending message:", error)
      throw error
    }
  },

  deleteMessage: async (id: number) => {
    try {
      const response = await fetch(`${PHP_API_BASE}/messages.php`, {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id }),
      })
      if (!response.ok) throw new Error('Failed to delete message')
      return await response.json()
    } catch (error) {
      console.error("Error deleting message:", error)
      throw error
    }
  },

  // GALLERY ENDPOINTS
  getGalleryImages: async () => {
    try {
      const response = await fetch(`${PHP_API_BASE}/gallery.php`)
      if (!response.ok) throw new Error('Failed to fetch gallery images')
      return await response.json()
    } catch (error) {
      console.error("Error fetching gallery images:", error)
      return []
    }
  },

  uploadGalleryImage: async (imageData: { image_url: string; trip_name: string; description: string }) => {
    try {
      const response = await fetch(`${PHP_API_BASE}/gallery.php`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify(imageData),
      })
      if (!response.ok) throw new Error('Failed to upload image')
      return await response.json()
    } catch (error) {
      console.error("Error uploading image:", error)
      throw error
    }
  },

  deleteGalleryImage: async (id: number) => {
    try {
      const response = await fetch(`${PHP_API_BASE}/gallery.php`, {
        method: 'DELETE',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id }),
      })
      if (!response.ok) throw new Error('Failed to delete image')
      return await response.json()
    } catch (error) {
      console.error("Error deleting image:", error)
      throw error
    }
  },

  // Initialize sample data in database (run once)
  initializeSampleTrips: async () => {
    try {
      const trips = await tripAPI.getTrips()
      if (trips.length > 0) return // Already initialized

      const sampleTrips = [
        {
          title: "مغامرة الصحراء",
          destination: "مرزوقة",
          description: "اختبر سحر الصحراء مع رحلات الجمل والمخيمات الصحراوية التقليدية",
          price: 1299,
          originalPrice: 1599,
          duration: 4,
          startDate: "2025-01-15",
          endDate: "2025-01-19",
          image: "/sahara-desert-camel-camp-sunset.jpg",
          rating: 4.8,
          reviews: 156,
          location: "tangier",
          maxParticipants: 20,
          status: "active",
          includes: ["رحلة الجمل", "مخيم صحراوي", "الوجبات", "مرشد سياحي"],
          highlights: ["غروب الشمس الساحر", "تجربة النوم تحت النجوم", "الثقافة البدوية"],
          accommodation: "خيمة بربرية تقليدية",
          accommodationDetails: "خيام مريحة مع أسرة دافئة",
          itinerary: [
            { day: 1, title: "الوصول", description: "الاستقبال من مراكش" },
            { day: 2, title: "استكشاف", description: "رحلة الجمل" },
          ],
        },
      ]

      for (const trip of sampleTrips) {
        await tripAPI.createTrip(trip)
      }
    } catch (error) {
      console.error("Error initializing sample trips:", error)
    }
  },
}