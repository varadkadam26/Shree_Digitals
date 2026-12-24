const mongoose = require('mongoose');

const weatherSchema = new mongoose.Schema({
  farm: {
    type: mongoose.Schema.Types.ObjectId,
    ref: 'Farm',
    required: true
  },
  date: {
    type: Date,
    required: true
  },
  location: {
    city: String,
    state: String,
    country: String
  },
  temperature: {
    current: Number,
    min: Number,
    max: Number,
    unit: { type: String, default: 'celsius' }
  },
  humidity: Number,
  pressure: Number,
  wind: {
    speed: Number,
    direction: String,
    unit: { type: String, default: 'kmh' }
  },
  precipitation: {
    amount: Number,
    probability: Number,
    unit: { type: String, default: 'mm' }
  },
  conditions: {
    type: { type: String, default: 'clear' },
    icon: String,
    description: String
  },
  forecast: [{
    date: Date,
    temperature: Number,
    precipitation: Number,
    conditions: String
  }],
  sunrise: Date,
  sunset: Date,
  uvIndex: Number,
  createdAt: {
    type: Date,
    default: Date.now
  }
});

module.exports = mongoose.model('Weather', weatherSchema);