const mongoose = require('mongoose');

const fieldSchema = new mongoose.Schema({
  name: {
    type: String,
    required: [true, 'Field name is required']
  },
  farm: {
    type: mongoose.Schema.Types.ObjectId,
    ref: 'Farm',
    required: true
  },
  area: {
    type: Number,
    required: true
  },
  areaUnit: {
    type: String,
    enum: ['acres', 'hectares', 'square_meters'],
    default: 'acres'
  },
  soilType: {
    type: String,
    enum: ['sandy', 'clay', 'loamy', 'silty', 'peaty', 'chalky']
  },
  irrigationType: {
    type: String,
    enum: ['drip', 'sprinkler', 'flood', 'pivot', 'manual'],
    default: 'drip'
  },
  slope: Number,
  drainage: {
    type: String,
    enum: ['poor', 'moderate', 'good', 'excellent'],
    default: 'moderate'
  },
  cropHistory: [{
    crop: String,
    season: String,
    yield: Number,
    year: Number
  }],
  soilPH: Number,
  organicMatter: Number,
  notes: String,
  status: {
    type: String,
    enum: ['available', 'planted', 'harvested', 'fallow'],
    default: 'available'
  },
  createdAt: {
    type: Date,
    default: Date.now
  }
});

module.exports = mongoose.model('Field', fieldSchema);