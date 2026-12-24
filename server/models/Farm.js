const mongoose = require('mongoose');

const farmSchema = new mongoose.Schema({
  name: {
    type: String,
    required: [true, 'Farm name is required'],
    trim: true
  },
  location: {
    type: String,
    required: [true, 'Location is required']
  },
  address: String,
  area: {
    type: Number,
    required: [true, 'Farm area is required']
  },
  areaUnit: {
    type: String,
    enum: ['acres', 'hectares', 'square_meters'],
    default: 'acres'
  },
  soilType: {
    type: String,
    enum: ['sandy', 'clay', 'loamy', 'silty', 'peaty', 'chalky'],
    default: 'loamy'
  },
  description: String,
  owner: {
    type: mongoose.Schema.Types.ObjectId,
    ref: 'User'
  },
  coordinates: {
    lat: Number,
    lng: Number
  },
  status: {
    type: String,
    enum: ['active', 'inactive', 'maintenance'],
    default: 'active'
  },
  createdAt: {
    type: Date,
    default: Date.now
  }
});

module.exports = mongoose.model('Farm', farmSchema);